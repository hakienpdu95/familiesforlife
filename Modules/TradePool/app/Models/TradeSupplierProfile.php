<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\SupplierEligibility;

class TradeSupplierProfile extends BaseModel
{
    use HasUuidKey;

    protected $table = 'trade_supplier_profiles';

    protected $fillable = [
        'uuid', 'ocop_subject_id', 'eligibility', 'can_issue_einvoice',
        'food_safety_cert_no', 'food_safety_cert_expiry',
        'contact_name', 'contact_phone', 'contact_email',
        'reminder_cycle_days', 'last_reminded_at', 'reliability_score', 'reliability_breakdown', 'reliability_computed_at',
        'eligibility_override_reason', 'approved_by', 'approved_at', 'notes',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'eligibility' => SupplierEligibility::class,
        'can_issue_einvoice' => 'boolean',
        'food_safety_cert_expiry' => 'date',
        'reminder_cycle_days' => 'integer',
        'last_reminded_at' => 'datetime',
        'reliability_score' => 'decimal:2',
        'reliability_breakdown' => 'array',
        'reliability_computed_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function ocopSubject(): BelongsTo
    {
        return $this->belongsTo(OcopSubject::class, 'ocop_subject_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function productProfiles(): HasMany
    {
        return $this->hasMany(TradeProductProfile::class, 'ocop_subject_id', 'ocop_subject_id');
    }

    public function recognitions(): HasMany
    {
        return $this->hasMany(TradeRecognition::class, 'ocop_subject_id', 'ocop_subject_id');
    }

    public function accessLinks(): HasMany
    {
        return $this->hasMany(TradeAccessLink::class, 'ocop_subject_id', 'ocop_subject_id');
    }

    public function foodSafetyExpiresSoon(): bool
    {
        return $this->food_safety_cert_expiry !== null
            && $this->food_safety_cert_expiry->lte(now()->addDays((int) config('tradepool.cert_expiry_warning_days', 60)));
    }
}
