<?php

namespace Modules\ProvinceShowcase\Features\CampaignManagement\Http;

use App\Http\Controllers\Controller;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;
use Modules\ProvinceShowcase\Features\CampaignManagement\Actions\DeleteProvinceCampaignAction;
use Modules\ProvinceShowcase\Features\CampaignManagement\Actions\SaveProvinceCampaignAction;
use Modules\ProvinceShowcase\Features\CampaignManagement\Actions\ToggleCampaignSpotlightAction;
use Modules\ProvinceShowcase\Features\CampaignManagement\Data\ProvinceCampaignData;
use Modules\ProvinceShowcase\Features\CampaignManagement\Queries\ListProvinceCampaignsHandler;
use Modules\ProvinceShowcase\Features\CampaignManagement\Queries\ListProvinceCampaignsQuery;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;
use Modules\ProvinceShowcase\Support\ProvinceTabColor;

class CampaignAdminController extends Controller
{
    public function edit(Request $request, Province $province, ListProvinceCampaignsHandler $campaignHandler): View
    {
        $this->authorize('update', $province);

        $province->loadMissing('region:id,name');
        $campaignList = $campaignHandler->handle(new ListProvinceCampaignsQuery($province->getKey()));

        $campaigns = ProvinceCampaign::query()
            ->where('province_id', $province->getKey())
            ->orderByDesc('year')
            ->get();

        $campaign = $request->query('new')
            ? null
            : ($request->filled('campaign')
                ? $campaigns->firstWhere('id', (int) $request->query('campaign'))
                : $campaigns->first());

        if ($request->filled('campaign') && ! $campaign) {
            abort(404);
        }

        $spotlight = ProvinceCampaign::spotlight();
        $minContrast = (float) config('provinceshowcase.campaign_min_contrast', 4.5);

        return view('provinceshowcase::admin.campaigns.edit', compact('province', 'campaigns', 'campaign', 'campaignList', 'spotlight', 'minContrast'));
    }

    public function save(Request $request, Province $province, SaveProvinceCampaignAction $action): RedirectResponse
    {
        $this->authorize('update', $province);

        $campaign = $request->filled('campaign_id')
            ? ProvinceCampaign::query()->where('province_id', $province->getKey())->findOrFail((int) $request->input('campaign_id'))
            : null;

        $data = ProvinceCampaignData::from($this->validated($request, $province, $campaign));
        $campaign = $action->handle($province, $data, $campaign, $request->file('logo'));

        return redirect()->route('backend.provinces.campaign.edit', ['province' => $province, 'campaign' => $campaign->getKey()])
            ->with('success', __('Đã lưu chiến dịch ":name".', ['name' => $campaign->name_vi]));
    }

    public function spotlight(Request $request, Province $province, ProvinceCampaign $campaign, ToggleCampaignSpotlightAction $action): RedirectResponse
    {
        $this->authorize('update', $province);
        abort_unless((int) $campaign->province_id === (int) $province->getKey(), 404);

        $on = $request->boolean('spotlight');
        $action->handle($campaign, $on);

        return back()->with('success', $on
            ? __('Đã chỉ định ":name" làm tâm điểm trang đăng nhập.', ['name' => $campaign->name_vi])
            : __('Đã gỡ ":name" khỏi tâm điểm trang đăng nhập.', ['name' => $campaign->name_vi]));
    }

    public function destroy(Province $province, ProvinceCampaign $campaign, DeleteProvinceCampaignAction $action): RedirectResponse
    {
        $this->authorize('update', $province);
        abort_unless((int) $campaign->province_id === (int) $province->getKey(), 404);

        $name = $campaign->name_vi;
        $action->handle($campaign);

        return redirect()->route('backend.provinces.campaign.edit', $province)
            ->with('success', __('Đã xoá chiến dịch ":name".', ['name' => $name]));
    }

    private function validated(Request $request, Province $province, ?ProvinceCampaign $campaign): array
    {
        $request->merge([
            'directing_agencies' => collect(explode(';', (string) $request->input('directing_agencies')))
                ->map(fn ($v) => trim($v))
                ->filter()
                ->unique()
                ->implode('; ') ?: null,
            'palette' => collect((array) $request->input('palette', []))
                ->only(ProvinceCampaign::PALETTE_KEYS)
                ->map(fn ($v) => strtolower(trim((string) $v)) ?: null)
                ->filter()
                ->all(),
            'stats' => $this->rows($request, 'stats', ['label', 'value']),
            'milestones' => $this->rows($request, 'milestones', ['title', 'starts_on', 'ends_on', 'date_label', 'venue', 'host']),
        ]);

        $minContrast = (float) config('provinceshowcase.campaign_min_contrast', 4.5);

        $validator = validator($request->all(), [
            'year' => ['required', 'integer', 'between:2000,2100',
                Rule::unique('province_campaigns', 'year')->where('province_id', $province->getKey())->ignore($campaign?->getKey())],
            'badge' => ['nullable', 'string', 'max:120'],
            'name_vi' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'theme_vi' => ['nullable', 'string', 'max:255'],
            'theme_en' => ['nullable', 'string', 'max:255'],
            'intro' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=120,min_height=60'],
            'remove_logo' => ['nullable', 'boolean'],
            'palette' => ['array'],
            'palette.*' => ['regex:/^#[0-9a-f]{6}$/'],
            'stats' => ['array', 'max:4'],
            'stats.*.label' => ['required', 'string', 'max:80'],
            'stats.*.value' => ['required', 'string', 'max:40'],
            'stats.*.kind' => ['required', Rule::in(ProvinceCampaign::STAT_KINDS)],
            'milestones' => ['array', 'max:40'],
            'milestones.*.title' => ['required', 'string', 'max:255'],
            'milestones.*.starts_on' => ['required', 'date'],
            'milestones.*.ends_on' => ['nullable', 'date', 'after_or_equal:milestones.*.starts_on'],
            'milestones.*.date_label' => ['nullable', 'string', 'max:60'],
            'milestones.*.venue' => ['nullable', 'string', 'max:255'],
            'milestones.*.host' => ['nullable', 'string', 'max:255'],
            'milestones.*.is_tentative' => ['nullable', 'boolean'],
            'legal_reference' => ['nullable', 'string', 'max:500'],
            'legal_url' => ['nullable', 'url:http,https', 'max:500'],
            'directing_agencies' => ['nullable', 'string', 'max:500'],
            'source_note' => ['nullable', 'string', 'max:500'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'is_spotlight' => ['nullable', 'boolean'],
        ], [
            'year.unique' => __('Tỉnh/thành này đã có chiến dịch năm :input.'),
            'logo.image' => __('Logo phải là tệp ảnh.'),
            'logo.mimes' => __('Logo chỉ chấp nhận PNG, JPG hoặc WEBP.'),
            'logo.max' => __('Logo tối đa 4MB.'),
            'logo.dimensions' => __('Logo tối thiểu 120×60px.'),
            'palette.*.regex' => __('Mã màu phải có dạng #RRGGBB.'),
            'stats.max' => __('Tối đa :max số liệu.'),
            'milestones.max' => __('Tối đa :max mốc sự kiện.'),
            'milestones.*.ends_on.after_or_equal' => __('Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.'),
            'legal_url.url' => __('Link văn bản không hợp lệ — phải bắt đầu bằng https://'),
        ], [
            'stats.*.label' => __('nhãn số liệu'),
            'stats.*.value' => __('giá trị số liệu'),
            'milestones.*.title' => __('tên mốc sự kiện'),
            'milestones.*.starts_on' => __('ngày bắt đầu của mốc'),
            'name_vi' => __('tên chiến dịch'),
            'year' => __('năm'),
        ]);

        $validator->after(function (Validator $v) use ($request, $minContrast) {
            $palette = array_merge(ProvinceCampaign::defaultPalette(), (array) $request->input('palette', []));

            if (! preg_match('/^#[0-9a-f]{6}$/', $palette['primary']) || ! preg_match('/^#[0-9a-f]{6}$/', $palette['surface'])) {
                return;
            }

            $onButton = ProvinceTabColor::contrast($palette['primary'], ProvinceTabColor::textColor($palette['primary']));
            $onSurface = ProvinceTabColor::contrast($palette['primary'], $palette['surface']);

            if ($onButton < $minContrast) {
                $v->errors()->add('palette.primary', __('Màu chính chỉ đạt độ tương phản :ratio:1 với chữ trên nút, cần tối thiểu :min:1.', ['ratio' => number_format($onButton, 2), 'min' => $minContrast]));
            }

            if ($onSurface < $minContrast) {
                $v->errors()->add('palette.surface', __('Màu chính trên màu nền chỉ đạt :ratio:1, cần tối thiểu :min:1.', ['ratio' => number_format($onSurface, 2), 'min' => $minContrast]));
            }
        });

        $validated = $validator->validate();

        unset($validated['logo']);
        $validated['year'] = (int) $validated['year'];
        $validated['palette'] = $request->input('palette', []);
        $validated['stats'] = collect($validated['stats'] ?? [])->map(fn ($row) => [
            'label' => $row['label'],
            'value' => $row['value'],
            'kind' => $row['kind'],
        ])->values()->all();
        $validated['milestones'] = collect($validated['milestones'] ?? [])->map(fn ($row) => [
            'title' => $row['title'],
            'starts_on' => $row['starts_on'],
            'ends_on' => $row['ends_on'] ?? null,
            'date_label' => $row['date_label'] ?? null,
            'venue' => $row['venue'] ?? null,
            'host' => $row['host'] ?? null,
            'is_tentative' => (bool) ($row['is_tentative'] ?? false),
        ])->sortBy('starts_on')->values()->all();
        $validated['is_spotlight'] = $request->boolean('is_spotlight');
        $validated['remove_logo'] = $request->boolean('remove_logo');

        return $validated;
    }

    private function rows(Request $request, string $key, array $fields): array
    {
        return collect((array) $request->input($key, []))
            ->filter(fn ($row) => is_array($row))
            ->map(fn (array $row) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row))
            ->filter(fn (array $row) => collect($fields)->contains(fn ($f) => filled($row[$f] ?? null)))
            ->values()
            ->all();
    }
}
