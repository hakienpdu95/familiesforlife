<?php

namespace Modules\ProvinceShowcase\Models;

use App\Foundation\Models\BaseModel;
use App\Models\Province;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ProvinceCampaign extends BaseModel
{
    public const CACHE_KEY = 'province_campaigns.spotlight.v1';

    public const PALETTE_KEYS = ['primary', 'secondary', 'accent', 'highlight', 'surface'];

    public const STAT_KINDS = ['actual', 'target'];

    protected $fillable = [
        'province_id', 'year', 'badge', 'name_vi', 'name_en', 'theme_vi', 'theme_en', 'intro',
        'logo', 'logo_width', 'logo_height', 'palette', 'stats', 'milestones',
        'legal_reference', 'legal_url', 'directing_agencies', 'source_note',
        'starts_on', 'ends_on', 'is_spotlight',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'logo_width' => 'integer',
            'logo_height' => 'integer',
            'palette' => 'array',
            'stats' => 'array',
            'milestones' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_spotlight' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function spotlight(): ?self
    {
        try {
            $attributes = Cache::rememberForever(
                self::CACHE_KEY,
                fn () => static::query()->where('is_spotlight', true)->first()?->getAttributes() ?? [],
            );
        } catch (QueryException) {
            return null;
        }

        if (! is_array($attributes) || $attributes === []) {
            return null;
        }

        return (new static)->newFromBuilder($attributes);
    }

    public static function defaultPalette(): array
    {
        return config('provinceshowcase.campaign_default_palette');
    }

    public function resolvedPalette(): array
    {
        $palette = self::defaultPalette();

        foreach (self::PALETTE_KEYS as $key) {
            $hex = strtolower(trim((string) ($this->palette[$key] ?? '')));

            if (preg_match('/^#[0-9a-f]{6}$/', $hex)) {
                $palette[$key] = $hex;
            }
        }

        return $palette;
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::url($this->logo) : null;
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CampaignActivity::class, 'campaign_id');
    }

    public function activityGroups(): HasMany
    {
        return $this->hasMany(CampaignActivityGroup::class, 'campaign_id');
    }
}
