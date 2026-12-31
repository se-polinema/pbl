<?php

namespace App\Support;

use App\Models\Setting;

/** Student login switch: the stored setting wins over the configured default. */
class SiakadLogin
{
    public static function enabled(): bool
    {
        return (bool) (int) Setting::get('siakad_login_enabled', config('services.siakad.enabled') ? '1' : '0');
    }
}
