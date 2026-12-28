# Diagnostics

Diagnostics codés d'après la CIM-10, maladies à déclarer et rapport sanitaire du mois.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Diagnostics` dans `.env`. Ses données restent en base.
- **Droits** : `DIAGNOSTICS`, `RAPPORT_SANITAIRE`, `CODES_DIAGNOSTIC`.
- **Modèles** : `CodeDiagnostic`, `Diagnostic`.
- **Services** : `CatalogueService`, `RapportSanitaireService`, `StatistiquesMorbidite`.
- **Points d'extension ouverts** : `rapport.sanitaire`.
- **Points d'extension utilisés** : `fhir`, `patient.rattachements`, `patient.dossier`, `statistiques`.

Tests du module : `php artisan test modules/Diagnostics/Tests`
