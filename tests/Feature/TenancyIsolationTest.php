<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    // Ensure tenant connection exists in config
    if (! Config::has('database.connections.tenant')) {
        $pgsql = Config::get('database.connections.pgsql');
        Config::set('database.connections.tenant', $pgsql);
    }

    // Clean up tenants from previous tests
    Config::set('database.default', 'pgsql');
    DB::purge('pgsql');

    tenancy()->end();
    Tenant::all()->each(fn ($t) => $t->delete());
});

it('isolates data between tenants', function () {
    $tenantA = Tenant::create([
        'id' => (string) Str::uuid(),
        'site_key' => 'key-a-'.Str::random(5),
        'name' => 'Tenant A',
        'plan' => 'pro',
    ]);

    $tenantB = Tenant::create([
        'id' => (string) Str::uuid(),
        'site_key' => 'key-b-'.Str::random(5),
        'name' => 'Tenant B',
        'plan' => 'pro',
    ]);

    // Write inside Tenant A's schema
    tenancy()->initialize($tenantA);

    DB::table('visitor_events')->insert([
        'visitor_uuid' => (string) Str::uuid(),
        'event_type' => 'page_view',
        'page_url' => '/home',
        'attributes' => '{}',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $countInA = DB::table('visitor_events')->count();
    tenancy()->end();

    // Switch to Tenant B — must see zero rows
    tenancy()->initialize($tenantB);
    $countInB = DB::table('visitor_events')->count();
    tenancy()->end();

    expect($countInA)->toBe(1)
        ->and($countInB)->toBe(0);
});

it('resolves correct tenant schema from X-Site-Key header', function () {
    $siteKey = 'my-site-key-'.Str::random(8);

    $tenant = Tenant::create([
        'id' => (string) Str::uuid(),
        'site_key' => $siteKey,
        'name' => 'Header Test Tenant',
        'plan' => 'starter',
    ]);

    // Ensure tenant DB is set up
    $manager = $tenant->database()->manager();
    if (! $manager->databaseExists($tenant->database()->getName())) {
        $manager->createDatabase($tenant);
    }

    // Run migrations for this tenant
    Artisan::call('tenants:migrate', [
        '--tenants' => [$tenant->id],
        '--force' => true,
    ]);

    $response = $this->withHeader('X-Site-Key', $siteKey)
        ->getJson('/api/v1/health');

    $response->assertOk()
        ->assertJson(['tenant' => 'Header Test Tenant']);
});
