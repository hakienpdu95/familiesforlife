<?php

namespace Modules\TradePool\Concerns;

use Illuminate\Support\Str;

trait HasUuidKey
{
    public static function bootHasUuidKey(): void
    {
        static::creating(function ($model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
