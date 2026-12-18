<?php

namespace Modules\TradePool\Features\BuyerVerification\Data;

use Spatie\LaravelData\Data;

class BuyerProfileData extends Data
{
    public function __construct(
        public readonly string $organization_name,
        public readonly string $buyer_type,
        public readonly string $contact_name,
        public readonly string $phone,
        public readonly string $province_code = '01',
        public readonly ?string $email = null,
        public readonly ?int $outlet_count = null,
        public readonly ?string $address = null,
    ) {}
}
