<?php

namespace App\Licensing;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client of FAVORIX LICENSE HUB: activation, periodic signed check, cache, grace period,
 * and the list of licensed modules (licence features + core modules).
 */
class LicenseClient
{
    public const CACHE_KEY = 'favorix_license.result';

    public const LAST_VALID_KEY = 'favorix_license.last_valid';

    /** @var array<string, mixed>|null */
    private $result = null;

    public function configured(): bool
    {
        return config('favorix_license.server_url') !== '' && config('favorix_license.api_key') !== ''
            && config('favorix_license.license_key') !== '';
    }

    public function enforced(): bool
    {
        return (bool) config('favorix_license.enforce', false);
    }

    /** @return array<string, mixed> valid, status, message, features, expires_at */
    public function check(bool $fresh = false): array
    {
        if ($this->result !== null && ! $fresh) {
            return $this->result;
        }
        if (! $this->configured()) {
            return $this->result = $this->invalid('NOT_CONFIGURED', 'Licence non configurée (LICENSE_SERVER_URL, LICENSE_SERVER_API_KEY, LICENSE_KEY).');
        }
        if (! $fresh && is_array($cached = Cache::get(self::CACHE_KEY))) {
            return $this->result = $cached;
        }

        try {
            $response = $this->post('/api/v1/activations/check', [
                'license_key' => config('favorix_license.license_key'),
                'instance_id' => $this->instanceId(),
                'activation_token' => Cache::get('favorix_license.activation_token'),
                'current_metrics' => [],
            ]);
        } catch (Throwable $e) {
            Log::warning('[FAVORIX licence] Serveur de licences injoignable.', ['error' => $e->getMessage()]);

            return $this->result = $this->grace();
        }

        $result = $this->normalize($response);
        if ($result['valid']) {
            Cache::put(self::CACHE_KEY, $result, max(60, (int) config('favorix_license.cache_ttl', 3600)));
            Cache::put(self::LAST_VALID_KEY, ['at' => time(), 'result' => $result], max(60, (int) config('favorix_license.grace_period', 86400)) * 2);
        } else {
            // A refusal is kept one minute, so a refused licence does not call the hub on every request.
            Cache::put(self::CACHE_KEY, $result, 60);
        }

        return $this->result = $result;
    }

    /** @return array<string, mixed> */
    public function activate(array $metrics = []): array
    {
        $result = $this->normalize($this->post('/api/v1/activations', [
            'license_key' => config('favorix_license.license_key'),
            'instance_id' => $this->instanceId(),
            'current_metrics' => $metrics,
            'metadata' => ['app_version' => (string) config('app.version', ''), 'php_version' => PHP_VERSION],
        ]));
        if ($result['valid'] && is_string($result['activation_token'] ?? null)) {
            Cache::forever('favorix_license.activation_token', $result['activation_token']);
        }
        $this->flush();

        return $result;
    }

    /** @return list<string> licensed module codes (core always included) */
    public function modules(): array
    {
        $core = array_values((array) config('favorix_license.core_modules', []));
        $result = $this->check();
        if (! $result['valid']) {
            return $core;
        }

        return array_values(array_unique(array_merge($core, (array) ($result['features'] ?? []))));
    }

    public function allows(string $module): bool
    {
        return in_array($module, $this->modules(), true);
    }

    public function flush(): void
    {
        $this->result = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function instanceId(): string
    {
        $id = (string) config('favorix_license.instance_id', '');

        return $id !== '' ? $id : (string) config('favorix_license.product_slug').'@'.parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    /** @return array<string, mixed> */
    private function post(string $path, array $payload): array
    {
        $response = Http::withToken((string) config('favorix_license.api_key'))->acceptJson()->timeout(10)
            ->post(rtrim((string) config('favorix_license.server_url'), '/').$path, $payload);
        $json = $response->json();

        return is_array($json) ? $json + ['_http' => $response->status()] : ['_http' => $response->status()];
    }

    /** @return array<string, mixed> */
    private function normalize(array $response): array
    {
        $ok = ($response['valid'] ?? $response['activated'] ?? false) === true;
        if (! $ok) {
            return $this->invalid((string) ($response['reason'] ?? $response['status'] ?? 'INVALID'),
                (string) ($response['message'] ?? 'Licence refusée par le serveur.'));
        }

        $signature = $response['signature'] ?? null;
        $signed = $response;
        unset($signed['signature'], $signed['metrics'], $signed['is_quota_exceeded'], $signed['has_warnings'], $signed['_http']);
        if (! is_string($signature) || ! LicenseSignature::verify($signed, $signature, (string) config('favorix_license.api_key'))) {
            Log::critical('[FAVORIX licence] Signature invalide : réponse refusée.');

            return $this->invalid('SIGNATURE_INVALID', 'Réponse du serveur de licences non authentique.');
        }

        return [
            'valid' => true,
            'status' => (string) ($response['status'] ?? 'active'),
            'message' => 'Licence valide.',
            'features' => array_values(array_filter((array) ($response['features'] ?? []), 'is_string')),
            'expires_at' => $response['expires_at'] ?? null,
            'activation_token' => $response['activation_token'] ?? null,
        ];
    }

    /** During the grace period, keep the last licensed modules (never an empty list). */
    private function grace(): array
    {
        $last = Cache::get(self::LAST_VALID_KEY);
        $grace = (int) config('favorix_license.grace_period', 86400);
        if (is_array($last) && (time() - (int) $last['at']) < $grace) {
            return ['status' => 'grace', 'message' => 'Serveur injoignable : période de grâce.'] + $last['result'];
        }

        return $this->invalid('SERVER_UNREACHABLE', 'Serveur de licences injoignable et période de grâce écoulée.');
    }

    /** @return array<string, mixed> */
    private function invalid(string $status, string $message): array
    {
        return ['valid' => false, 'status' => $status, 'message' => $message, 'features' => [], 'expires_at' => null];
    }
}
