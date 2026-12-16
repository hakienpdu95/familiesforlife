<?php

use Illuminate\Support\Facades\Route;
use Modules\ProvinceShowcase\Features\CampaignActivities\Http\CampaignActivityAdminController;
use Modules\ProvinceShowcase\Features\CampaignManagement\Http\CampaignAdminController;
use Modules\ProvinceShowcase\Features\ProvinceManagement\Http\ProvinceAdminController;
use Modules\ProvinceShowcase\Features\ProvinceManagement\Http\ProvinceApiController;
use Modules\ProvinceShowcase\Features\PublicShowcase\Http\ProvincePublicController;

/**
 * spec/Province_Showcase_Technical_Specification.md §7.1 — route công khai, không có admin CRUD
 * (§6.2). show() tự resolve theo slug thủ công (không dùng implicit route-model-binding —
 * App\Models\Province đang được dùng ở nhiều nơi bind theo id/province_code, không nên override
 * getRouteKeyName() toàn cục).
 *
 * {type} lấy trực tiếp từ provinces.place_type ('tinh'|'thanh-pho' — 2 giá trị enum duy nhất,
 * xem migration create_provinces_table) — Huế là "Thành phố Trung Ương" (place_type=thanh-pho)
 * nên phải là /thanh-pho/hue, không phải /tinh/hue; Cà Mau (place_type=tinh) là /tinh/ca-mau.
 * Controller đối chiếu $type với $province->place_type thật, sai prefix (vd /tinh/hue) → 404,
 * tránh 2 URL cùng trỏ 1 nội dung.
 */
Route::name('province.public.')->group(function (): void {
    Route::get('dia-phuong', [ProvincePublicController::class, 'index'])->name('index');
    Route::get('{type}/{slug}', [ProvincePublicController::class, 'show'])
        ->whereIn('type', ['tinh', 'thanh-pho'])
        ->name('show');
});

Route::middleware(['auth'])
    ->prefix('dashboard/provinces')
    ->name('backend.provinces.')
    ->group(function (): void {
        Route::get('/', [ProvinceAdminController::class, 'index'])->name('index');
        Route::get('{province}/edit', [ProvinceAdminController::class, 'edit'])->name('edit');
        Route::put('{province}', [ProvinceAdminController::class, 'update'])->name('update');
        Route::get('{province}/campaign', [CampaignAdminController::class, 'edit'])->name('campaign.edit');
        Route::put('{province}/campaign', [CampaignAdminController::class, 'save'])->name('campaign.save');
        Route::patch('{province}/campaign/{campaign}/spotlight', [CampaignAdminController::class, 'spotlight'])->name('campaign.spotlight');
        Route::delete('{province}/campaign/{campaign}', [CampaignAdminController::class, 'destroy'])->name('campaign.destroy');
        Route::get('{province}/activities', [CampaignActivityAdminController::class, 'index'])->name('activities.index');
        Route::post('{province}/activities', [CampaignActivityAdminController::class, 'store'])->name('activities.store');
        Route::get('{province}/activities/export', [CampaignActivityAdminController::class, 'export'])->name('activities.export');
        Route::post('{province}/activities/bulk', [CampaignActivityAdminController::class, 'bulk'])->name('activities.bulk');
        Route::post('{province}/activities/import', [CampaignActivityAdminController::class, 'import'])->name('activities.import');
        Route::post('{province}/activities/groups', [CampaignActivityAdminController::class, 'saveGroup'])->name('activities.groups.save');
        Route::delete('{province}/activities/groups/{group}', [CampaignActivityAdminController::class, 'destroyGroup'])->name('activities.groups.destroy');
        Route::put('{province}/activities/{activity}', [CampaignActivityAdminController::class, 'update'])->name('activities.update');
        Route::delete('{province}/activities/{activity}', [CampaignActivityAdminController::class, 'destroy'])->name('activities.destroy');
    });

Route::middleware(['auth'])
    ->prefix('backend/api/provinces')
    ->name('backend.api.provinces.')
    ->group(function (): void {
        Route::get('items', [ProvinceApiController::class, 'index'])->name('items');
    });
