# SoinsInfirmiers

Plan de soins infirmiers, suivi des prescriptions au quotidien et constantes vitales.

- **Dépend de** : [Patients](../Patients/README.md), [Soins](../Soins/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=SoinsInfirmiers` dans `.env`. Ses données restent en base.
- **Droits** : `SOINS`.
- **Modèles** : `ReleveConstantes`, `SoinPlanifie`.
- **Services** : `StatistiquesSoins`.
- **Points d'extension ouverts** : `service.patients`, `acte.realise`.
- **Points d'extension utilisés** : `facturation.declencheurs`, `patient.rattachements`, `patient.dossier`, `statistiques`.

Tests du module : `php artisan test modules/SoinsInfirmiers/Tests`
