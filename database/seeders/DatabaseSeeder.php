<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate:fresh --seed
     *  - AccessSeeder / SiteContentSeeder / CrmSeeder : real data (brochure + Excel lists)
     *  - ErpDemoSeeder                                : demo operations data (local & staging only)
     */
    public function run(): void
    {
        $this->call([
            AccessSeeder::class,
            SiteContentSeeder::class,
            CrmSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(ErpDemoSeeder::class);
        }
    }
}
