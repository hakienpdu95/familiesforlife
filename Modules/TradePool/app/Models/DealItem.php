<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Ocop\Models\OcopProduct;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Enums\MilestoneType;

class DealItem extends BaseModel
{
    use HasUuidKey;

    protected $table = 'deal_items';

    protected $fillable = [
        'uuid', 'deal_id', 'ocop_subject_id', 'ocop_product_id', 'snapshot', 'agreed_unit_price', 'unit', 'stage', 'peak_stage',
        'first_trial_order_on', 'replaced_by_item_id', 'dropped_reason', 'dropped_note', 'dropped_at', 'dropped_while_available', 'success_fee_rate',
        'shipping_batch_code', 'delivery_note', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'agreed_unit_price' => 'decimal:2',
        'stage' => DealStage::class,
        'peak_stage' => DealStage::class,
        'dropped_at' => 'datetime',
        'dropped_while_available' => 'boolean',
        'first_trial_order_on' => 'date',
        'dropped_reason' => DropReason::class,
        'success_fee_rate' => 'decimal:2',
    ];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function ocopSubject(): BelongsTo
    {
        return $this->belongsTo(OcopSubject::class, 'ocop_subject_id');
    }

    public function ocopProduct(): BelongsTo
    {
        return $this->belongsTo(OcopProduct::class, 'ocop_product_id');
    }

    public function productProfile(): BelongsTo
    {
        return $this->belongsTo(TradeProductProfile::class, 'ocop_product_id', 'ocop_product_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(DealMilestone::class)->orderBy('occurred_on')->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(DealMilestone::class)->where('type', MilestoneType::ORDER)->orderBy('order_seq');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(DealFollowup::class)->orderBy('due_on');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_item_id');
    }

    public function replaces(): HasOne
    {
        return $this->hasOne(self::class, 'replaced_by_item_id');
    }

    public function isActive(): bool
    {
        return ! $this->stage->isClosed();
    }

    public function productName(): string
    {
        return (string) ($this->snapshot['product_name'] ?? $this->ocopProduct?->name ?? '');
    }

    public function subjectName(): string
    {
        return (string) ($this->snapshot['subject_display_name'] ?? $this->ocopSubject?->name ?? '');
    }

    public function effectiveFeeRate(): float
    {
        return (float) ($this->success_fee_rate ?? $this->deal->effectiveFeeRate());
    }
}
