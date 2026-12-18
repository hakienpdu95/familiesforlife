<?php

namespace Modules\TradePool\Features\Alerts\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Modules\TradePool\Features\Alerts\Data\AlertCandidate;
use Modules\TradePool\Features\Alerts\Detectors\AlertDetector;
use Modules\TradePool\Features\Alerts\Detectors\CertExpiryDetector;
use Modules\TradePool\Features\Alerts\Detectors\DisputedMilestoneDetector;
use Modules\TradePool\Features\Alerts\Detectors\FollowupOverdueDetector;
use Modules\TradePool\Features\Alerts\Detectors\SupplyRiskDetector;
use Modules\TradePool\Models\TradeAlert;
use Modules\TradePool\Notifications\TradePoolNotification;
use Modules\TradePool\Support\TradePoolRecipients;

class SyncTradeAlertsAction
{
    use AsAction;

    public const DETECTORS = [
        SupplyRiskDetector::class,
        CertExpiryDetector::class,
        FollowupOverdueDetector::class,
        DisputedMilestoneDetector::class,
    ];

    /** @return array{detected: int, opened: int, reopened: int, escalated: int, resolved: int, notified: int, recipients: int} */
    public function handle(bool $dryRun = false, bool $notify = true): array
    {
        $candidates = collect();
        $types = [];

        foreach (self::DETECTORS as $class) {
            /** @var AlertDetector $detector */
            $detector = app($class);
            $types[] = $detector->type()->value;

            foreach ($detector->detect() as $candidate) {
                $candidates->put($candidate->fingerprint, $candidate);
            }
        }

        $stats = ['detected' => $candidates->count(), 'opened' => 0, 'reopened' => 0, 'escalated' => 0, 'resolved' => 0, 'notified' => 0, 'recipients' => 0];
        $existing = TradeAlert::query()->whereIn('fingerprint', $candidates->keys())->get()->keyBy('fingerprint');

        $toResolve = TradeAlert::query()->open()->whereIn('type', $types)->whereNotIn('fingerprint', $candidates->keys());
        $stats['resolved'] = (clone $toResolve)->count();

        if ($dryRun) {
            $stats['opened'] = $candidates->keys()->diff($existing->keys())->count();
            $stats['reopened'] = $existing->filter(fn (TradeAlert $a) => $a->resolved_at !== null)->count();

            return $stats;
        }

        $now = now();
        $due = collect();

        DB::transaction(function () use ($candidates, $existing, $toResolve, $now, &$stats, $due) {
            foreach ($candidates as $fingerprint => $candidate) {
                $alert = $existing->get($fingerprint) ?? new TradeAlert(['fingerprint' => $fingerprint, 'first_detected_at' => $now]);
                $event = $this->apply($alert, $candidate, $now);

                if ($event !== null) {
                    $stats[$event]++;
                }

                if ($this->shouldNotify($alert, $now)) {
                    $due->push($alert);
                }
            }

            $toResolve->update(['resolved_at' => $now, 'updated_at' => $now]);
        });

        if ($notify && $due->isNotEmpty()) {
            $recipients = TradePoolRecipients::managers();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, $this->digest($due));
                TradeAlert::query()->whereKey($due->pluck('id'))->update(['notified_at' => $now]);
                $stats['notified'] = $due->count();
                $stats['recipients'] = $recipients->count();
            }
        }

        return $stats;
    }

    private function apply(TradeAlert $alert, AlertCandidate $candidate, $now): ?string
    {
        $event = null;

        if (! $alert->exists) {
            $event = 'opened';
        } elseif ($alert->resolved_at !== null) {
            $event = 'reopened';
            $alert->fill(['resolved_at' => null, 'acknowledged_at' => null, 'acknowledged_by' => null, 'notified_at' => null, 'first_detected_at' => $now]);
        } elseif ($this->rank($candidate->severity) > $this->rank($alert->severity)) {
            $event = 'escalated';
            $alert->fill(['acknowledged_at' => null, 'acknowledged_by' => null, 'notified_at' => null]);
        }

        $alert->fill([
            'type' => $candidate->type,
            'severity' => $candidate->severity,
            'title' => mb_substr($candidate->title, 0, 255),
            'body' => $candidate->body,
            'url' => $candidate->url,
            'payload' => $candidate->payload,
            'ocop_subject_id' => $candidate->ocopSubjectId,
            'deal_item_id' => $candidate->dealItemId,
            'last_detected_at' => $now,
        ])->save();

        return $event;
    }

    private function shouldNotify(TradeAlert $alert, $now): bool
    {
        if ($alert->notified_at === null) {
            return true;
        }

        return $alert->acknowledged_at === null
            && $alert->notified_at->lte($now->copy()->subDays((int) config('tradepool.alerts.renotify_days', 7)));
    }

    private function rank(?AlertSeverity $severity): int
    {
        return $severity === AlertSeverity::ERROR ? 2 : ($severity === AlertSeverity::WARNING ? 1 : 0);
    }

    /** @param  Collection<int, TradeAlert>  $alerts */
    private function digest(Collection $alerts): TradePoolNotification
    {
        $sorted = $alerts->sortByDesc(fn (TradeAlert $a) => $this->rank($a->severity))->values();
        $counts = $sorted->groupBy(fn (TradeAlert $a) => $a->type->value)
            ->map(fn (Collection $group, string $type) => AlertType::from($type)->label().': '.$group->count())
            ->implode(' · ');

        return new TradePoolNotification(
            type: TradePoolNotification::ALERTS,
            title: __('Trade-Pool: :count cảnh báo cần xử lý', ['count' => $sorted->count()]),
            body: $counts,
            url: route('backend.trade-pool.alerts.index'),
            severity: $sorted->contains(fn (TradeAlert $a) => $a->severity === AlertSeverity::ERROR) ? 'error' : 'warning',
            lines: $sorted->take(15)->map(fn (TradeAlert $a) => $a->title)->all(),
            meta: ['alerts' => $sorted->pluck('uuid')->all()],
        );
    }
}
