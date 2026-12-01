<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds a demo catalogue and the default algorithm configuration. No accounts are created here.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(StudySmartCatalogSeeder::class);
        $this->call(SiteSettingSeeder::class);
    }
}
