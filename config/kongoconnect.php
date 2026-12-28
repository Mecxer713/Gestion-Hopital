<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | KongoConnect License Key
    |--------------------------------------------------------------------------
    |
    | This is the license key provided by KongoFiscal. It is used to securely
    | sign and encrypt all outgoing payloads.
    |
    */
    'license_key' => env('KONGO_LICENSE_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | KongoConnect Device Token
    |--------------------------------------------------------------------------
    |
    | A unique token identifying the local device or agent installing this connector.
    |
    */
    'device_token' => env('KONGO_DEVICE_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | KongoFiscal Base URL
    |--------------------------------------------------------------------------
    |
    | The base URL of the KongoFiscal Middleware API.
    |
    */
    'base_url' => env('KONGO_BASE_URL', 'https://localhost:5001'),

    /*
    |--------------------------------------------------------------------------
    | NIF (Numéro d'Identification Fiscale)
    |--------------------------------------------------------------------------
    |
    | Le NIF de l'entreprise, utilisé pour signer les factures fiscales.
    | Peut aussi être configuré dans les Settings > Fiscal > NIF.
    |
    */
    'nif' => env('KONGO_NIF', ''),
];
