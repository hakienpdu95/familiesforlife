<?php

namespace Modules\ProvinceShowcase\Support;

use App\Models\Province;

class ProvinceProfile
{
    public static function checks(Province $province): array
    {
        return [
            __('Logo') => filled($province->logo),
            __('Khẩu hiệu') => filled($province->slogan),
            __('Giới thiệu') => filled($province->description),
            __('Ảnh cover') => filled($province->cover_image),
            __('Thẻ nổi bật') => ! empty($province->highlight_tags),
            __('Video TVC') => filled($province->tvc_video_url),
            __('Bản đồ VR360') => filled($province->vr360_map_url),
        ];
    }

    public static function score(array $checks): int
    {
        return $checks ? (int) round(count(array_filter($checks)) / count($checks) * 100) : 0;
    }
}
