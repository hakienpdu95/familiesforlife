<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\AlertSeverity;
use Modules\TradePool\Enums\AlertType;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class TradeAlert extends Model
{
    use HasUuidKey;
    use LogsActivity;

    protected $table = 'trade_alerts';

    protected $fillable = [
        'uuid', 'fingerprint', 'type', 'severity', 'title', 'body', 'url', 'payload', 'ocop_subject_id', 'deal_item_id',
        'first_detected_at', 'last_detected_at', 'notified_at', 'acknowledged_at', 'acknowledged_by', 'resolved_at',
    ];

    protected $casts = [
        'type' => AlertType::class,
        'severity' => AlertSeverity::class,
        'payload' => 'array',
        'first_detected_at' => 'datetime',
        'last_detected_at' => 'datetime',
        'notified_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['severity', 'acknowledged_at', 'resolved_at'])->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public static function pendingCount(): int
    {
        return self::query()->open()->whereNull('acknowledged_at')->count();
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }
}
