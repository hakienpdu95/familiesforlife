<?php

namespace Modules\ProvinceShowcase\Providers;

use App\Models\Province;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewInstance;
use Modules\ProvinceShowcase\Features\LoginSpotlight\BuildLoginSpotlightAction;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;
use Modules\ProvinceShowcase\Policies\ProvincePolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * spec/Province_Showcase_Technical_Specification.md §6.2 — module này KHÔNG có admin CRUD,
 * chỉ có trang danh sách read-only dashboard/provinces (ProvinceManagement slice).
 */
class ProvinceShowcaseServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'ProvinceShowcase';

    protected string $nameLower = 'provinceshowcase';

    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Province::class, ProvincePolicy::class);

        View::composer('auth::layouts.split', function (ViewInstance $view): void {
            $campaign = ProvinceCampaign::spotlight();
            $view->with('spotlight', $campaign ? BuildLoginSpotlightAction::run($campaign) : null);
        });
    }
}
