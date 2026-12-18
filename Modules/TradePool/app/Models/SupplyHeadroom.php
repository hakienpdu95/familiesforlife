<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ocop\Models\OcopProduct;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\HeadroomAvailability;
use Modules\TradePool\Enums\HeadroomDataQuality;
use Modules\TradePool\Enums\HeadroomSource;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SupplyHeadroom extends Model
{
    use HasUuidKey;
    use LogsActivity;

    public const UPDATED_AT = null;

    protected $table = 'supply_headrooms';

    protected $fillable = [
        'uuid', 'ocop_product_id', 'ocop_subject_id', 'availability', 'available_qty', 'committed_qty',
        'unit', 'valid_until', 'data_quality', 'source', 'access_link_id', 'recorded_by', 'note',
    ];

    protected $casts = [
        'availability' => HeadroomAvailability::class,
        'data_quality' => HeadroomDataQuality::class,
        'source' => HeadroomSource::class,
        'available_qty' => 'decimal:2',
        'committed_qty' => 'decimal:2',
        'valid_until' => 'date',
        'created_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function ocopProduct(): BelongsTo
    {
        return $this->belongsTo(OcopProduct::class, 'ocop_product_id');
    }

    public function ocopSubject(): BelongsTo
    {
        return $this->belongsTo(OcopSubject::class, 'ocop_subject_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function accessLink(): BelongsTo
    {
        return $this->belongsTo(TradeAccessLink::class, 'access_link_id');
    }
}
