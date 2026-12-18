<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Enums\PriceBasis;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class WholesalePriceTier extends Model
{
    use LogsActivity;

    protected $table = 'wholesale_price_tiers';

    protected $fillable = [
        'ocop_product_id', 'min_qty', 'max_qty', 'unit_price', 'price_basis',
        'effective_from', 'effective_to', 'created_by',
    ];

    protected $casts = [
        'min_qty' => 'decimal:2',
        'max_qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'price_basis' => PriceBasis::class,
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function ocopProduct(): BelongsTo
    {
        return $this->belongsTo(OcopProduct::class, 'ocop_product_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('effective_to');
    }

    public function covers(float $qty): bool
    {
        return $qty >= (float) $this->min_qty && ($this->max_qty === null || $qty <= (float) $this->max_qty);
    }
}
