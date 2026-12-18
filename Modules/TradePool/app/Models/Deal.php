<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\DealStage;
use Modules\TradePool\Enums\DealStatus;

class Deal extends BaseModel
{
    use HasUuidKey;

    protected $table = 'deals';

    protected $fillable = [
        'uuid', 'code', 'buyer_profile_id', 'buyer_rfq_id', 'trade_pool_id', 'trade_quote_id', 'campaign_activity_id',
        'owner_id', 'success_fee_rate', 'status', 'mou_signed_on', 'closed_reason', 'note', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'status' => DealStatus::class,
        'success_fee_rate' => 'decimal:2',
        'mou_signed_on' => 'date',
    ];

    public function buyerProfile(): BelongsTo
    {
        return $this->belongsTo(BuyerProfile::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(TradeQuote::class, 'trade_quote_id');
    }

    public function campaignActivity(): BelongsTo
    {
        return $this->belongsTo(CampaignActivity::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DealItem::class);
    }

    public function activeItems(): HasMany
    {
        return $this->items()->whereNotIn('stage', [DealStage::DROPPED, DealStage::REPLACED]);
    }

    public function effectiveFeeRate(): float
    {
        return (float) ($this->success_fee_rate ?? config('tradepool.success_fee_rate', 5.00));
    }
}
