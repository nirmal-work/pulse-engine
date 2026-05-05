<?php

namespace App\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class TestTenantConfigServiceProvider extends ServiceProvider
{
    public function register()
    {
        if (app()->environment('testing')) {
            $pgsql = Config::get('database.connections.pgsql');
            if ($pgsql && ! Config::get('database.connections.tenant')) {
                Config::set('database.connections.tenant', $pgsql);
            }
        }
    }
}
