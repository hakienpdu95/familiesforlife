<?php

namespace Modules\TradePool\Database\Seeders;

use Illuminate\Database\Seeder;

class TradePoolDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TradePoolPermissionSeeder::class);
    }
}
