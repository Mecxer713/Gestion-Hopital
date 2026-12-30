<?php

namespace App\Licensing;

/** HMAC-SHA256 over canonical JSON (keys sorted recursively), as signed by FAVORIX LICENSE HUB. */
class LicenseSignature
{
    public static function sign(array $payload, string $secret): string
    {
        return hash_hmac('sha256', self::canonicalize($payload), $secret);
    }

    public static function verify(array $payload, string $signature, string $secret): bool
    {
        return $secret !== '' && hash_equals(self::sign($payload, $secret), $signature);
    }

    public static function canonicalize(array $payload): string
    {
        self::sortRecursive($payload);

        return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function sortRecursive(array &$array): void
    {
        ksort($array);
        foreach ($array as &$value) {
            if (is_array($value)) {
                self::sortRecursive($value);
            }
        }
    }
}
