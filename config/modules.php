<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

/*
| Modules du logiciel. L'ordre compte pour les migrations et le démarrage :
| un module vient après ceux dont il dépend.
*/

return [
    'liste' => [
        Modules\Administration\AdministrationModule::class,
        Modules\Exploitation\ExploitationModule::class,
        Modules\Impression\ImpressionModule::class,
        Modules\Patients\PatientsModule::class,
        Modules\Confidentialite\ConfidentialiteModule::class,
        Modules\Formulaires\FormulairesModule::class,
        Modules\Stock\StockModule::class,
        Modules\Soins\SoinsModule::class,
        Modules\Laboratoire\LaboratoireModule::class,
        Modules\Imagerie\ImagerieModule::class,
        Modules\Facturation\FacturationModule::class,
        Modules\Assurances\AssurancesModule::class,
        Modules\Admissions\AdmissionsModule::class,
        Modules\Pharmacie\PharmacieModule::class,
        Modules\Hospitalisation\HospitalisationModule::class,
        Modules\SoinsInfirmiers\SoinsInfirmiersModule::class,
        Modules\Bloc\BlocModule::class,
        Modules\Agenda\AgendaModule::class,
        Modules\RH\RHModule::class,
        Modules\Logistique\LogistiqueModule::class,
        Modules\Urgences\UrgencesModule::class,
        Modules\Maternite\MaterniteModule::class,
        Modules\Diagnostics\DiagnosticsModule::class,
        Modules\Transferts\TransfertsModule::class,
        Modules\Echanges\EchangesModule::class,
        Modules\Portail\PortailModule::class,
        Modules\Groupe\GroupeModule::class,
        Modules\Rapports\RapportsModule::class,
    ],

    // Noms séparés par des virgules, par exemple « Maternite,Imagerie ».
    'desactives' => array_values(array_filter(array_map('trim', explode(',', (string) env('MODULES_DESACTIVES', ''))))),
];
