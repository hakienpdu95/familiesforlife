<?php

namespace Modules\ProvinceShowcase\Models;

use App\Foundation\Models\BaseModel;
use App\Models\Province;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Event\Models\Event;
use Modules\ProvinceShowcase\Enums\ActivityDatePrecision;
use Modules\ProvinceShowcase\Enums\ActivityFormat;
use Modules\ProvinceShowcase\Enums\CampaignActivityStatus;

class CampaignActivity extends BaseModel
{
    protected $fillable = [
        'campaign_id', 'group_id', 'organizer_province_id', 'organizer_name', 'title', 'time_label',
        'starts_on', 'ends_on', 'date_precision', 'is_lunar', 'venue_text', 'venue_province_id',
        'venue_country', 'format', 'host_agency', 'partner_agencies', 'status', 'tags', 'extra_fields',
        'source_ref', 'notes', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_lunar' => 'boolean',
            'tags' => 'array',
            'extra_fields' => 'array',
            'sort_order' => 'integer',
            'status' => CampaignActivityStatus::class,
            'date_precision' => ActivityDatePrecision::class,
            'format' => ActivityFormat::class,
        ];
    }

    public function scopeInvolving(Builder $query, Province $province): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('organizer_province_id', $province->getKey())
            ->orWhereHas('campaign', fn (Builder $c) => $c->where('province_id', $province->getKey())));
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(ProvinceCampaign::class, 'campaign_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CampaignActivityGroup::class, 'group_id');
    }

    public function organizerProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'organizer_province_id');
    }

    public function venueProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'venue_province_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'campaign_activity_id');
    }

    public function organizerLabel(): ?string
    {
        return $this->organizerProvince?->name ?? $this->organizer_name;
    }

    public function isAbroad(): bool
    {
        return filled($this->venue_country) && mb_strtolower($this->venue_country) !== 'việt nam';
    }

    public function timeText(): string
    {
        if (filled($this->time_label)) {
            return $this->time_label;
        }

        if (! $this->starts_on) {
            return __('Chưa xác định');
        }

        return $this->ends_on && ! $this->ends_on->equalTo($this->starts_on)
            ? format_date($this->starts_on).' – '.format_date($this->ends_on)
            : format_date($this->starts_on);
    }
}
