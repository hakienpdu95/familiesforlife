<?php

return [
    /*
     * Default disk for new uploads.
     * Override per-collection via 'disk' key in collections config.
     */
    'disk' => env('MEDIA_DISK', 'public'),

    /*
     * CDN base URL. When set, MediaUrlService prepends this to storage_key
     * instead of calling Storage::disk()->url().
     * Changing CDN domain = change this one env var, zero DB updates.
     */
    'cdn_url' => env('MEDIA_CDN_URL'),

    /*
     * TTL for Jodit orphan cleanup (hours from last_touched_at).
     * 72h accounts for long editing sessions and weekend work.
     */
    'jodit_orphan_ttl_hours' => 72,

    /*
     * TTL for FilePond draft cleanup (hours from media.created_at).
     * FilePond has no touch mechanism — any draft older than TTL was never submitted.
     */
    'filepond_orphan_ttl_hours' => 72,

    /*
     * Per-collection configuration.
     * is_public:    true  → static URL via disk/CDN
     *               false → temporaryUrl (presigned, 30 min)
     * disk:         override global disk for this collection
     * conversions:  which variants to generate (must match conversion_settings keys)
     * max_size_kb:  per-upload size limit
     * allowed_mime: allowlist; ['*'] = any MIME
     */
    'collections' => [
        'avatar' => [
            'max_size_kb'  => 5120,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'medium'],
        ],
        'logo' => [
            'max_size_kb'  => 5120,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'medium'],
        ],
        'thumbnail' => [
            'max_size_kb'  => 5120,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'medium'],
        ],
        'cover' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'small', 'medium', 'preview'],
        ],
        // spec/RealEstateForSale_Technical_Specification.md §4.4 — gallery đa ảnh (max 6, kéo
        // thả sắp thứ tự qua order_column có sẵn của Spatie) — KHÔNG thêm vào
        // MediaUploadController::SINGLE_FILE_COLLECTIONS (multi-file mặc định).
        'real_estate_gallery' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'medium'],
        ],
        'product_gallery' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'small', 'medium', 'preview'],
        ],
        'ocop_gallery' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'small', 'medium', 'preview'],
        ],
        'ocop_label_docs' => [
            'max_size_kb'  => 153600,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_quality_declaration' => [
            'max_size_kb'  => 153600,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_test_reports' => [
            'max_size_kb'  => 153600,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_quality_certs' => [
            'max_size_kb'  => 153600,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_subject_gallery' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['thumb', 'small', 'medium'],
        ],
        'ocop_subject_business_licenses' => [
            'max_size_kb'  => 20480,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_subject_ocop_certs' => [
            'max_size_kb'  => 20480,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_subject_quality_certs' => [
            'max_size_kb'  => 20480,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'ocop_subject_food_safety_certs' => [
            'max_size_kb'  => 20480,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'trade_recognition_certificates' => [
            'max_size_kb'  => 20480,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'trade_deal_evidence' => [
            'max_size_kb'  => 20480,
            'allowed_mime' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'trade_deal_batch_photos' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        // spec/Media_Library_Technical_Specification.md §7.5 — collection riêng cho Banner,
        // KHÔNG dùng chung `cover`: `.banner-slot__img { width:100%; height:auto }` không ép
        // aspect ratio cố định, trong khi `cover.thumb` crop cứng 150×150 vuông sẽ làm méo/cắt
        // sai bố cục banner ngang. Không có `thumb` — chỉ scale giữ nguyên tỷ lệ.
        'banner' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'is_public'    => true,
            'conversions'  => ['medium', 'preview'],
        ],
        'attachments' => [
            'max_size_kb'  => 51200,
            'allowed_mime' => [
                // Documents
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'text/plain',
                'text/csv',
                'application/zip',
                'application/x-zip-compressed',
                // Images
                'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            ],
            'is_public'    => true,
            'conversions'  => [],
        ],
        'attachments_private' => [
            'max_size_kb'  => 51200,
            'allowed_mime' => [
                // Documents
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'text/plain',
                'text/csv',
                'application/zip',
                'application/x-zip-compressed',
                // Images
                'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            ],
            'is_public'    => false,
            'disk'         => 'local',
            'conversions'  => [],
        ],
        'jodit_content' => [
            'max_size_kb'  => 10240,
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'is_public'    => true,
            'conversions'  => ['small', 'medium'],
        ],
    ],

    /*
     * Conversion variant settings.
     * method: 'crop' (cover, fills dimensions) | 'scale' (resize preserving ratio)
     */
    'conversion_settings' => [
        'small' => [
            'width'   => 480,
            'height'  => null,
            'method'  => 'scale',
            'quality' => 72,
        ],
        'thumb' => [
            'width'   => 150,
            'height'  => 150,
            'method'  => 'crop',
            'quality' => 85,
        ],
        'medium' => [
            'width'   => 800,
            'height'  => null,
            'method'  => 'scale',
            'quality' => 82,
        ],
        'preview' => [
            'width'   => 1200,
            'height'  => null,
            'method'  => 'scale',
            'quality' => 80,
        ],
    ],
];
