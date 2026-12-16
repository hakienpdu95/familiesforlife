<?php

namespace Modules\ProvinceShowcase\Models;

use App\Foundation\Models\BaseModel;
use App\Models\Province;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignActivityGroup extends BaseModel
{
    public const FIELD_TYPES = ['text', 'textarea', 'number', 'url', 'date', 'select'];

    protected $fillable = ['campaign_id', 'parent_id', 'province_id', 'code', 'name', 'description', 'fields', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'fields' => 'array'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(ProvinceCampaign::class, 'campaign_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CampaignActivity::class, 'group_id');
    }

    public function label(): string
    {
        return trim(($this->code ? $this->code.'. ' : '').$this->name);
    }
}
