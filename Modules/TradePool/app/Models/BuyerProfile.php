<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\BuyerStatus;
use Modules\TradePool\Enums\BuyerType;

class BuyerProfile extends BaseModel
{
    use HasUuidKey;

    protected $table = 'buyer_profiles';

    protected $fillable = [
        'uuid', 'user_id', 'organization_name', 'buyer_type', 'outlet_count',
        'contact_name', 'phone', 'email', 'province_code', 'address',
        'status', 'verified_by', 'verified_at', 'rejection_reason',
        'allow_public_reference', 'public_reference_consented_at', 'public_reference_recorded_by', 'public_reference_note',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'buyer_type' => BuyerType::class,
        'status' => BuyerStatus::class,
        'outlet_count' => 'integer',
        'verified_at' => 'datetime',
        'allow_public_reference' => 'boolean',
        'public_reference_consented_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(TradeQuote::class, 'buyer_profile_id');
    }

    public function isVerified(): bool
    {
        return $this->status === BuyerStatus::VERIFIED;
    }
}
