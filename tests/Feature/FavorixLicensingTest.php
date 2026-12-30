<?php

namespace Tests\Feature;

use App\Licensing\LicenseClient;
use App\Licensing\LicenseSignature;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** FAVORIX licensing kit: signed checks, grace period and module gating (contract: docs/licensing/CONTRACT.md of FAVORIX STORE). */
class FavorixLicensingTest extends TestCase
{
    private string $optional = '';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cache.default' => 'array',
            'favorix_license.server_url' => 'https://licences.test',
            'favorix_license.api_key' => 'sk_test_key',
            'favorix_license.license_key' => 'LIC-TEST',
            'favorix_license.instance_id' => 'inst-test',
            'favorix_license.enforce' => true,
        ]);
        $modules = array_keys((array) config('favorix_license.modules'));
        $core = (array) config('favorix_license.core_modules');
        $this->optional = (string) (array_values(array_diff($modules, $core))[0] ?? 'optional-module');
        Route::middleware('license.module:'.$this->optional)->get('/__favorix-licence-test', fn () => 'ouvert');
        if ((string) config('app.key') === '') {
            config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]); // the web group encrypts cookies
        }
        Route::middleware('web')->get('/__favorix-route-module-test', fn () => 'ouvert')->name('__favorix.route-module');
        Cache::flush();
        app()->forgetInstance(LicenseClient::class);
    }

    private function signed(array $features, string $key = 'sk_test_key'): array
    {
        $payload = ['valid' => true, 'activated' => true, 'status' => 'active', 'license_key' => 'LIC-TEST', 'instance_id' => 'inst-test',
            'features' => $features, 'expires_at' => null, 'timestamp' => 1767000000];

        return $payload + ['signature' => LicenseSignature::sign($payload, $key), 'metrics' => [], 'is_quota_exceeded' => false, 'has_warnings' => false];
    }

    public function test_the_catalogue_is_declared_and_core_modules_are_in_it(): void
    {
        $modules = (array) config('favorix_license.modules');
        $this->assertNotEmpty($modules);
        $this->assertNotSame('', (string) config('favorix_license.product_slug'));
        foreach ((array) config('favorix_license.core_modules') as $core) {
            $this->assertArrayHasKey($core, $modules);
        }
    }

    public function test_a_signed_licence_opens_its_modules_and_the_core(): void
    {
        Http::fake(['licences.test/*' => Http::response($this->signed([$this->optional]))]);
        $license = app(LicenseClient::class);

        $this->assertTrue($license->check()['valid']);
        $this->assertTrue($license->allows($this->optional));
        foreach ((array) config('favorix_license.core_modules') as $core) {
            $this->assertTrue($license->allows($core));
        }
        $this->get('/__favorix-licence-test')->assertOk()->assertSee('ouvert');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk_test_key'));
    }

    public function test_an_unlicensed_module_is_refused_when_enforced_and_only_logged_otherwise(): void
    {
        Http::fake(['licences.test/*' => Http::response($this->signed([]))]);
        $this->getJson('/__favorix-licence-test')->assertForbidden()->assertJson(['reason' => 'MODULE_NOT_LICENSED']);

        config(['favorix_license.enforce' => false]);
        $this->get('/__favorix-licence-test')->assertOk();
    }

    public function test_a_forged_signature_is_rejected(): void
    {
        Http::fake(['licences.test/*' => Http::response($this->signed([$this->optional], 'sk_wrong_key'))]);
        $result = app(LicenseClient::class)->check();

        $this->assertFalse($result['valid']);
        $this->assertSame('SIGNATURE_INVALID', $result['status']);
        $this->assertFalse(app(LicenseClient::class)->allows($this->optional));
    }

    public function test_the_grace_period_keeps_the_last_licensed_modules(): void
    {
        $down = false;
        $signed = $this->signed([$this->optional]);
        Http::fake(function () use (&$down, $signed) {
            if ($down) {
                throw new \Illuminate\Http\Client\ConnectionException('down');
            }

            return Http::response($signed);
        });
        app(LicenseClient::class)->check();

        Cache::forget(LicenseClient::CACHE_KEY);
        app()->forgetInstance(LicenseClient::class);
        $down = true;
        $result = app(LicenseClient::class)->check();

        $this->assertTrue($result['valid']);
        $this->assertSame('grace', $result['status']);
        $this->assertTrue(app(LicenseClient::class)->allows($this->optional));
    }

    public function test_routes_mapped_by_name_are_gated_without_touching_route_files(): void
    {
        Http::fake(['licences.test/*' => Http::response($this->signed([]))]);
        config(['favorix_license.route_modules' => [$this->optional => ['__favorix.route-module']]]);
        $this->getJson('/__favorix-route-module-test')->assertForbidden()->assertJson(['reason' => 'MODULE_NOT_LICENSED']);

        config(['favorix_license.route_modules' => []]);
        $this->get('/__favorix-route-module-test')->assertOk();
    }
}
