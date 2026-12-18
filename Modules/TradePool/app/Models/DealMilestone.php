<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use App\Models\User;
use App\Traits\HasManagedMedia;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\DeliveryStatus;
use Modules\TradePool\Enums\MilestoneType;
use Modules\TradePool\Enums\PaymentStatus;
use Modules\TradePool\Enums\TrustLevel;
use Spatie\MediaLibrary\HasMedia;

class DealMilestone extends BaseModel implements HasMedia
{
    use HasManagedMedia;
    use HasUuidKey;

    public const EVIDENCE_COLLECTION = 'trade_deal_evidence';

    public const PHOTO_COLLECTION = 'trade_deal_batch_photos';

    public const MAX_FILES = 10;

    protected $table = 'deal_milestones';

    protected $fillable = [
        'uuid', 'deal_item_id', 'type', 'occurred_on', 'order_seq', 'ordered_qty', 'delivered_qty', 'rejected_qty',
        'amount', 'delivery_status', 'payment_status', 'paid_amount', 'trust_level', 'note', 'recorded_by',
    ];

    protected $casts = [
        'type' => MilestoneType::class,
        'occurred_on' => 'date',
        'order_seq' => 'integer',
        'ordered_qty' => 'decimal:2',
        'delivered_qty' => 'decimal:2',
        'rejected_qty' => 'decimal:2',
        'amount' => 'decimal:2',
        'delivery_status' => DeliveryStatus::class,
        'payment_status' => PaymentStatus::class,
        'paid_amount' => 'decimal:2',
        'trust_level' => TrustLevel::class,
    ];

    public function dealItem(): BelongsTo
    {
        return $this->belongsTo(DealItem::class);
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(MilestoneConfirmation::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function confirmationBy(ConfirmationParty $party): ?MilestoneConfirmation
    {
        return $this->confirmations->first(fn (MilestoneConfirmation $c) => $c->party === $party);
    }

    public function isTrialOrder(): bool
    {
        return $this->type === MilestoneType::ORDER && $this->order_seq === 1;
    }
}
