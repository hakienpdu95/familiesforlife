<?php

namespace Modules\TradePool\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Modules\TradePool\Models\TradeSupplierProfile;

class HeadroomUpdateLinkMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly TradeSupplierProfile $profile,
        public readonly string $url,
        public readonly Carbon $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Cập nhật lượng hàng sẵn sàng giao sỉ'));
    }

    public function content(): Content
    {
        return new Content(view: 'tradepool::mail.headroom-update-link', with: [
            'subjectName' => $this->profile->ocopSubject?->name,
            'contactName' => $this->profile->contact_name,
            'url' => $this->url,
            'expiresAt' => $this->expiresAt,
        ]);
    }
}
