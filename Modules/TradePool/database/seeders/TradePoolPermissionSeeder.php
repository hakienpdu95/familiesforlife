<?php

namespace Modules\TradePool\Database\Seeders;

use App\Enums\PermissionEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TradePoolPermissionSeeder extends Seeder
{
    private const GRANTS = [
        'platform_ops' => [
            PermissionEnum::TRADE_POOL_MANAGE,
            PermissionEnum::TRADE_POOL_VERIFY_BUYERS,
            PermissionEnum::TRADE_POOL_VIEW_PRICES,
            PermissionEnum::TRADE_POOL_REPORTS,
        ],
        'platform_viewer' => [
            PermissionEnum::TRADE_POOL_REPORTS,
        ],
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ([
            PermissionEnum::TRADE_POOL_MANAGE,
            PermissionEnum::TRADE_POOL_VERIFY_BUYERS,
            PermissionEnum::TRADE_POOL_VIEW_PRICES,
            PermissionEnum::TRADE_POOL_REPORTS,
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission->value, 'guard_name' => 'web']);
        }

        foreach (self::GRANTS as $roleName => $permissions) {
            Role::where('name', $roleName)->where('guard_name', 'web')->first()
                ?->givePermissionTo(array_map(fn (PermissionEnum $p) => $p->value, $permissions));
        }

        Role::where('name', 'super-admin')->where('guard_name', 'web')->first()?->syncPermissions(Permission::all());

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command?->info('  ✓ TradePool permissions seeded — platform_ops/platform_viewer.');
    }
}
