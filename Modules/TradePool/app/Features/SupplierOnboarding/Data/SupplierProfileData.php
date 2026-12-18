<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Data;

use Spatie\LaravelData\Data;

class SupplierProfileData extends Data
{
    public function __construct(
        public readonly string $contact_name,
        public readonly string $contact_phone,
        public readonly ?string $contact_email = null,
        public readonly bool $can_issue_einvoice = false,
        public readonly ?string $food_safety_cert_no = null,
        public readonly ?string $food_safety_cert_expiry = null,
        public readonly int $reminder_cycle_days = 30,
        public readonly ?string $notes = null,
    ) {}
}
