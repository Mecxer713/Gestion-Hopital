# Confidentialite

Journal des accès aux dossiers, consentements du patient et copie de son dossier.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Confidentialite` dans `.env`. Ses données restent en base.
- **Modèles** : `AccesDossier`, `Consentement`.
- **Services** : `JournalAcces`.
- **Points d'extension ouverts** : `patient.dossier`.
- **Points d'extension utilisés** : `patients.refus`, `acces.tracer`, `patient.consentement`, `patient.rattachements`, `patient.dossier`.

Tests du module : `php artisan test modules/Confidentialite/Tests`
