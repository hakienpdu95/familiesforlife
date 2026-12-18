<?php

namespace Modules\TradePool\Models;

use App\Foundation\Models\BaseModel;
use App\Traits\HasManagedMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ocop\Models\OcopProduct;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\RecognitionKind;
use Modules\TradePool\Enums\RecognitionLevel;
use Spatie\MediaLibrary\HasMedia;

class TradeRecognition extends BaseModel implements HasMedia
{
    use HasManagedMedia;
    use HasUuidKey;

    public const CERTIFICATE_COLLECTION = 'trade_recognition_certificates';

    public const MAX_CERTIFICATES = 5;

    protected $table = 'trade_recognitions';

    protected $fillable = [
        'uuid', 'ocop_subject_id', 'ocop_product_id', 'kind', 'level',
        'decision_no', 'decision_date', 'issuer', 'recognition_year', 'valid_until', 'note',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'kind' => RecognitionKind::class,
        'level' => RecognitionLevel::class,
        'decision_date' => 'date',
        'valid_until' => 'date',
        'recognition_year' => 'integer',
    ];

    public function ocopSubject(): BelongsTo
    {
        return $this->belongsTo(OcopSubject::class, 'ocop_subject_id');
    }

    public function ocopProduct(): BelongsTo
    {
        return $this->belongsTo(OcopProduct::class, 'ocop_product_id');
    }

    public function scopeInForce(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString()));
    }

    public function isInForce(): bool
    {
        return $this->valid_until === null || $this->valid_until->endOfDay()->isFuture();
    }
}
