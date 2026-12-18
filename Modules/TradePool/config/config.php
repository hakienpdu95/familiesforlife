<?php

return [
    'name' => 'TradePool',
    'headroom_stale_days' => (int) env('TRADEPOOL_HEADROOM_STALE_DAYS', 45),
    'link_ttl_days' => (int) env('TRADEPOOL_LINK_TTL_DAYS', 7),
    'success_fee_rate' => (float) env('TRADEPOOL_SUCCESS_FEE_RATE', 5.00),
    'quote_valid_days' => (int) env('TRADEPOOL_QUOTE_VALID_DAYS', 14),
    'cert_expiry_warning_days' => 60,
    'min_ocop_star' => 3,
    'followup_grace_days' => (int) env('TRADEPOOL_FOLLOWUP_GRACE_DAYS', 7),
    'followup_answer_days' => (int) env('TRADEPOOL_FOLLOWUP_ANSWER_DAYS', 7),
    'reliability' => [
        'window_days' => 180,
        'prior_mean' => 3.5,
        'prior_weight' => 2,
        'rejection_weight' => 5.0,
        'drop_penalty' => 0.5,
        'max_drop_penalty' => 1.5,
    ],
    'alerts' => [
        'renotify_days' => 7,
        'supply_risk_stages' => ['trial_order', 'repeat_30', 'stable_90'],
        'cert_critical_days' => 14,
        'backup_suggestions' => 3,
    ],
    'report' => [
        'min_group_size' => 3,
        'outlet_buckets' => [1, 5, 20],
    ],
];
