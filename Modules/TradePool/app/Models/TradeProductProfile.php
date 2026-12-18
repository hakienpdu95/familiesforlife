<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Ocop\Models\OcopProduct;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\StorageClass;

class TradeProductProfile extends BaseModel
{
    use HasUuidKey;

    protected $table = 'trade_product_profiles';

    protected $fillable = [
        'uuid', 'ocop_product_id', 'ocop_subject_id', 'is_listed', 'pack_spec', 'unit',
        'moq', 'monthly_capacity', 'shelf_life_days', 'season_months', 'lead_time_days', 'storage_class',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_listed' => 'boolean',
        'moq' => 'decimal:2',
        'monthly_capacity' => 'decimal:2',
        'shelf_life_days' => 'integer',
        'season_months' => 'array',
        'lead_time_days' => 'integer',
        'storage_class' => StorageClass::class,
    ];

    public function ocopProduct(): BelongsTo
    {
        return $this->belongsTo(OcopProduct::class, 'ocop_product_id');
    }

    public function ocopSubject(): BelongsTo
    {
        return $this->belongsTo(OcopSubject::class, 'ocop_subject_id');
    }

    public function headrooms(): HasMany
    {
        return $this->hasMany(SupplyHeadroom::class, 'ocop_product_id', 'ocop_product_id');
    }

    public function latestHeadroom(): HasOne
    {
        return $this->hasOne(SupplyHeadroom::class, 'ocop_product_id', 'ocop_product_id')->ofMany(['created_at' => 'max', 'id' => 'max']);
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(WholesalePriceTier::class, 'ocop_product_id', 'ocop_product_id');
    }

    public function currentPriceTiers(): HasMany
    {
        return $this->priceTiers()->whereNull('effective_to')->orderBy('min_qty');
    }

    public function isInSeason(?int $month = null): bool
    {
        $months = $this->season_months ?? [];

        return $months === [] || in_array($month ?? now()->month, array_map('intval', $months), true);
    }
}
