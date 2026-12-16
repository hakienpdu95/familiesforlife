<?php

namespace Modules\ProvinceShowcase\Features\CampaignActivities\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\ProvinceShowcase\Models\CampaignActivityGroup;

class ResolveGroupFieldsAction
{
    use AsAction;

    public function handle(Collection $groups): array
    {
        $byId = $groups->keyBy('id');
        $resolved = [];

        foreach ($byId as $id => $group) {
            $chain = [];
            $cursor = $group;
            $guard = 0;
            while ($cursor && $guard++ < 20) {
                array_unshift($chain, $cursor);
                $cursor = $cursor->parent_id ? $byId->get($cursor->parent_id) : null;
            }

            $fields = [];
            foreach ($chain as $g) {
                foreach ((array) $g->fields as $field) {
                    $fields[$field['key']] = [...$field, 'from' => $g->id];
                }
            }
            $resolved[$id] = array_values($fields);
        }

        return $resolved;
    }

    public static function normalizeDefinitions(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = trim((string) ($row['key'] ?? '')) ?: Str::slug($label, '_');
            $key = Str::slug($key, '_');
            $type = in_array($row['type'] ?? 'text', CampaignActivityGroup::FIELD_TYPES, true) ? $row['type'] : 'text';
            $options = $type === 'select'
                ? array_values(array_filter(array_map('trim', preg_split('/[\n;,]+/u', (string) ($row['options'] ?? '')))))
                : [];
            $out[$key] = ['key' => $key, 'label' => $label, 'type' => $type, 'options' => $options, 'required' => (bool) ($row['required'] ?? false)];
        }

        return array_values($out);
    }
}
