<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $settings = Cache::get('demo_settings');

        if (is_array($settings)) {
            if (array_key_exists('last_call_buffer', $settings)) {
                config(['app.last_call_buffer' => (int) $settings['last_call_buffer']]);
            }

            if (array_key_exists('allow_feriados', $settings)) {
                config([
                    'app.allow_feriados' => filter_var($settings['allow_feriados'], FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }
    }
}
