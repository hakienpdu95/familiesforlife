<?php

namespace Modules\TradePool\Notifications;

use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Shared\Notifications\NotificationData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TradePoolNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public const ALERTS = 'trade_pool_alerts';

    public const MILESTONE_DISPUTED = 'trade_pool_milestone_disputed';

    public const FOLLOWUP_BLOCKER = 'trade_pool_followup_blocker';

    /** @param  array<int, string>  $lines */
    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly string $severity = 'warning',
        public readonly array $lines = [],
        public readonly array $meta = [],
    ) {}

    protected function notificationType(): string
    {
        return $this->type;
    }

    public function toDatabase(object $notifiable): array
    {
        return NotificationData::make(
            type: $this->type,
            title: $this->title,
            body: $this->body,
            url: $this->url,
            icon: $this->severity === 'error' ? 'error' : 'warning',
            severity: $this->severity,
            meta: $this->meta,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('[Trade-Pool] '.$this->title)
            ->greeting($this->title)
            ->line($this->body);

        foreach ($this->lines as $line) {
            $mail->line('• '.$line);
        }

        return $mail->action(__('Mở trang xử lý'), $this->url);
    }
}
