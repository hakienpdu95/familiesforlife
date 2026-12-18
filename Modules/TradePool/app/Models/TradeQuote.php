<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\TradePool\Concerns\HasUuidKey;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class TradeQuote extends Model
{
    use HasUuidKey;
    use LogsActivity;

    protected $table = 'trade_quotes';

    protected $fillable = [
        'uuid', 'code', 'buyer_profile_id', 'buyer_rfq_id', 'trade_pool_id',
        'items', 'valid_until', 'total_amount', 'terms', 'created_by',
    ];

    protected $casts = [
        'items' => 'array',
        'valid_until' => 'date',
        'total_amount' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['code', 'buyer_profile_id', 'total_amount', 'valid_until'])->logOnlyDirty();
    }

    public function buyerProfile(): BelongsTo
    {
        return $this->belongsTo(BuyerProfile::class, 'buyer_profile_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
