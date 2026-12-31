<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Reference data needed in every environment. Creates no accounts and is safe to re-run. */
class ReferenceSeeder extends Seeder
{
    public const ROLES = ['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur', 'admin', 'industry_partner'];

    public function run(): void
    {
        foreach (self::ROLES as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Never overwrites what an admin has chosen.
        Setting::firstOrCreate(
            ['key' => 'siakad_login_enabled'],
            ['value' => config('services.siakad.enabled') ? '1' : '0'],
        );
    }
}
