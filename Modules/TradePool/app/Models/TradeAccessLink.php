<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Concerns\HasUuidKey;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\AccessLinkPurpose;

class TradeAccessLink extends Model
{
    use HasUuidKey;

    protected $table = 'trade_access_links';

    protected $fillable = [
        'uuid', 'purpose', 'party', 'ocop_subject_id', 'buyer_profile_id', 'deal_followup_id', 'deal_milestone_id',
        'expires_at', 'revoked_at', 'first_opened_at', 'last_used_at', 'use_count', 'sent_via', 'created_by',
    ];

    protected $casts = [
        'purpose' => AccessLinkPurpose::class,
        'party' => AccessLinkParty::class,
        'sent_via' => AccessLinkChannel::class,
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'first_opened_at' => 'datetime',
        'last_used_at' => 'datetime',
        'use_count' => 'integer',
    ];

    public function ocopSubject(): BelongsTo
    {
        return $this->belongsTo(OcopSubject::class, 'ocop_subject_id');
    }

    public function buyerProfile(): BelongsTo
    {
        return $this->belongsTo(BuyerProfile::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(DealMilestone::class, 'deal_milestone_id');
    }

    public function followup(): BelongsTo
    {
        return $this->belongsTo(DealFollowup::class, 'deal_followup_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
