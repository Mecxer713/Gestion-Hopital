# Formulaires

Fiches patient standard, que chaque hôpital adapte ou complète avec les siennes, et champs ajoutés au dossier du patient.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Formulaires` dans `.env`. Ses données restent en base.
- **Droits** : `FORMULAIRES`, `FICHES_PATIENT`.
- **Modèles** : `FichePatient`, `Formulaire`.
- **Services** : `ModelesStandard`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `patient.champs`, `patient.rattachements`, `patient.dossier`, `documents`.

Tests du module : `php artisan test modules/Formulaires/Tests`
