<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\FollowupBlocker;
use Modules\TradePool\Enums\FollowupCheckpoint;
use Modules\TradePool\Enums\FollowupStatus;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DealFollowup extends Model
{
    use HasUuidKey;
    use LogsActivity;

    protected $table = 'deal_followups';

    protected $fillable = [
        'uuid', 'deal_item_id', 'checkpoint', 'due_on', 'status', 'sent_at', 'answered_at', 'reordered',
        'blocker', 'blocker_note', 'answered_by_party', 'answered_by', 'access_link_id',
    ];

    protected $casts = [
        'checkpoint' => FollowupCheckpoint::class,
        'due_on' => 'date',
        'status' => FollowupStatus::class,
        'sent_at' => 'datetime',
        'answered_at' => 'datetime',
        'reordered' => 'boolean',
        'blocker' => FollowupBlocker::class,
        'answered_by_party' => ConfirmationParty::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function dealItem(): BelongsTo
    {
        return $this->belongsTo(DealItem::class);
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [FollowupStatus::SCHEDULED, FollowupStatus::SENT, FollowupStatus::OVERDUE]);
    }
}
