<?php

/*
 * FAVORIX licensing kit — modular licences issued by FAVORIX LICENSE HUB.
 * Contract: FAVORIX STORE docs/licensing/CONTRACT.md. Secrets live in .env only.
 */
return [
    'server_url' => env('LICENSE_SERVER_URL', ''),
    'api_key' => env('LICENSE_SERVER_API_KEY', ''),
    'license_key' => env('LICENSE_KEY', ''),
    'instance_id' => env('LICENSE_INSTANCE_ID', ''),
    'product_slug' => env('LICENSE_PRODUCT_SLUG', 'gestion-hopital'),
    'cache_ttl' => (int) env('LICENSE_CACHE_TTL', 3600),
    'grace_period' => min((int) env('LICENSE_GRACE_PERIOD', 86400), 604800),

    // false (default): nothing is blocked, refusals are only logged. true: unlicensed modules answer 403.
    'enforce' => (bool) env('LICENSE_ENFORCE', false),

    // Always included in any active licence of the product.
    'core_modules' => ['administration', 'patients', 'portail'],

    // Licensable modules (code => label), from the FAVORIX licensing catalogue.
    'modules' => [
        'administration' => 'Administration',
        'admissions' => 'Admissions',
        'agenda' => 'Agenda et rendez-vous',
        'assurances' => 'Assurances et tiers payants',
        'bloc' => 'Bloc opératoire',
        'confidentialite' => 'Confidentialité',
        'diagnostics' => 'Diagnostics',
        'echanges' => 'Échanges (interopérabilité)',
        'exploitation' => 'Exploitation',
        'facturation' => 'Facturation',
        'formulaires' => 'Formulaires',
        'groupe' => 'Multi-établissements (groupe)',
        'hospitalisation' => 'Hospitalisation',
        'imagerie' => 'Imagerie',
        'impression' => 'Impressions',
        'laboratoire' => 'Laboratoire',
        'logistique' => 'Logistique',
        'maternite' => 'Maternité',
        'patients' => 'Dossier patient',
        'pharmacie' => 'Pharmacie',
        'portail' => 'Portail',
        'rh' => 'Ressources humaines',
        'rapports' => 'Rapports',
        'soins' => 'Soins',
        'soins-infirmiers' => 'Soins infirmiers',
        'stock' => 'Stock',
        'transferts' => 'Transferts',
        'urgences' => 'Urgences',
    ],

    // Routes of each module, by route name pattern (code => ['payroll.*', …]), for apps without module folders.
    'route_modules' => [],

    // A controller in …\Modules\<Name>\… belongs to module kebab(<Name>) when that code is in the catalogue.
    'namespace_modules' => true,
];
