<?php

namespace Database\Seeders;

use App\Models\StudySmart\SiteSetting;
use App\Support\StudySmart\SiteSettingDefaults;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Adds missing settings, and refreshes each known setting's section, label, type and help text.
     * Values are never overwritten, so anything an administrator has changed is kept.
     */
    public function run(): void
    {
        foreach (SiteSettingDefaults::all() as $key => $setting) {
            $existing = SiteSetting::query()->where('key', $key)->first();
            if ($existing === null) {
                SiteSetting::query()->create($setting + ['key' => $key]);

                continue;
            }

            $existing->forceFill([
                'group' => $setting['group'],
                'label' => $setting['label'],
                'type' => $setting['type'],
                'help' => $setting['help'] ?? null,
            ])->save();
        }
    }
}
