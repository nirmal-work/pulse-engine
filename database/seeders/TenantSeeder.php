<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = [
            ['name' => 'Acme Corp',   'plan' => 'pro'],
            ['name' => 'Beta Store',  'plan' => 'starter'],
        ];

        foreach ($tenants as $data) {
            $tenant = Tenant::create([
                'id' => Str::uuid(),
                'site_key' => Str::random(32),
                'name' => $data['name'],
                'plan' => $data['plan'],
            ]);

            // This triggers schema creation + tenant migrations automatically
            $tenant->run(function () {
                // Optional: seed per-tenant test data here
            });

            $this->command->info("Created tenant: {$data['name']} | site_key: {$tenant->site_key}");
        }
    }
}
