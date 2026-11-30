<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (!defined('APP_SHORT')) define('APP_SHORT', config('ocm.short', 'OCM Clinic'));
        if (!defined('APP_NAME')) define('APP_NAME', config('ocm.name', 'OCM — Online Clinic Management'));
    }
}
