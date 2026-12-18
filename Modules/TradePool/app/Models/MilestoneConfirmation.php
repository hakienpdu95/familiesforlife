<?php

namespace Modules\TradePool\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\TradePool\Enums\ConfirmationDecision;
use Modules\TradePool\Enums\ConfirmationParty;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MilestoneConfirmation extends Model
{
    use LogsActivity;

    protected $table = 'milestone_confirmations';

    protected $fillable = [
        'deal_milestone_id', 'party', 'user_id', 'access_link_id', 'decision', 'confirmed_qty', 'confirmed_amount',
        'quality_rating', 'comment', 'ip', 'user_agent',
    ];

    protected $casts = [
        'party' => ConfirmationParty::class,
        'decision' => ConfirmationDecision::class,
        'confirmed_qty' => 'decimal:2',
        'confirmed_amount' => 'decimal:2',
        'quality_rating' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(DealMilestone::class, 'deal_milestone_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
