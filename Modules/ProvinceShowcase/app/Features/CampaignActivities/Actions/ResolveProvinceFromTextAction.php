<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use App\Models\Province;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

class ResolveProvinceFromTextAction
{
    use AsAction;

    private ?Collection $index = null;

    public function handle(?string $text): ?int
    {
        $key = self::normalize((string) $text);

        if ($key === '') {
            return null;
        }

        $this->index ??= Province::query()->get(['id', 'name', 'short_name'])
            ->flatMap(fn (Province $p) => collect([$p->name, $p->short_name])->filter()->mapWithKeys(fn ($n) => [self::normalize($n) => $p->getKey()]));

        return $this->index->get($key);
    }

    public static function normalize(string $text): string
    {
        $t = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
        $t = preg_replace('/^(tỉnh|thành phố|tp\.?)\s*/u', '', $t);

        return trim($t, ' .,;');
    }
}
