# Portail

Liens protégés envoyés au patient par SMS pour lire un résultat, ou voir et payer une facture.

- **Dépend de** : [Patients](../Patients/README.md), [Confidentialite](../Confidentialite/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Portail` dans `.env`. Ses données restent en base.
- **Droits** : `LIENS_PATIENT`.
- **Modèles** : `LienPatient`.
- **Services** : `PortailService`.
- **Points d'extension ouverts** : `portail`, `acces.tracer`.
- **Points d'extension utilisés** : `patient.rattachements`, `patient.dossier`.

Tests du module : `php artisan test modules/Portail/Tests`
