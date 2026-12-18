<?php

namespace Modules\TradePool\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Modules\TradePool\Enums\AccessLinkPurpose;

class DealLinkMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly AccessLinkPurpose $purpose,
        public readonly string $recipientName,
        public readonly string $productName,
        public readonly string $dealCode,
        public readonly string $url,
        public readonly Carbon $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->purpose === AccessLinkPurpose::FOLLOWUP_CHECK
            ? __('Tình hình tái đặt hàng :product (:code)', ['product' => $this->productName, 'code' => $this->dealCode])
            : __('Xác nhận giao nhận :product (:code)', ['product' => $this->productName, 'code' => $this->dealCode]));
    }

    public function content(): Content
    {
        return new Content(view: 'tradepool::mail.deal-link', with: [
            'isFollowup' => $this->purpose === AccessLinkPurpose::FOLLOWUP_CHECK,
            'recipientName' => $this->recipientName,
            'productName' => $this->productName,
            'dealCode' => $this->dealCode,
            'url' => $this->url,
            'expiresAt' => $this->expiresAt,
        ]);
    }
}
