# Confidentialite

Journal des accès aux dossiers, consentements du patient et copie de son dossier.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Confidentialite` dans `.env`. Ses données restent en base.
- **Droits** : `ACCES`, `CONSENTEMENTS`, `COPIE_DOSSIER`, `BRIS_DE_GLACE`.
- **Modèles** : `AccesDossier`, `AccesUrgence`, `Consentement`.
- **Services** : `JournalAcces`, `PatientDeLaRequete`.
- **Points d'extension ouverts** : `patient.dossier`, `patient.rattache`.
- **Points d'extension utilisés** : `patients.refus`, `acces.tracer`, `patient.consentement`, `patient.rattachements`, `patient.dossier`.

Tests du module : `php artisan test modules/Confidentialite/Tests`
