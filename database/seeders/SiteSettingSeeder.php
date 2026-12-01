<?php

namespace Database\Seeders;

use App\Models\StudySmart\SiteSetting;
use App\Support\StudySmart\SiteSettingDefaults;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /** Creates missing settings only, so edits made in the admin are never overwritten. */
    public function run(): void
    {
        foreach (SiteSettingDefaults::all() as $key => $setting) {
            SiteSetting::query()->firstOrCreate(['key' => $key], $setting + ['key' => $key]);
        }
    }
}
