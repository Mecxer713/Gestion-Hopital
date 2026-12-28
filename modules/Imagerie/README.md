# Imagerie

Demandes de radiographie, échographie et scanner, images et comptes rendus.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Imagerie` dans `.env`. Ses données restent en base.
- **Modèles** : `DemandeImagerie`, `ImageImagerie`.
- **Services** : `ImageService`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `fhir`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `sauvegarde.dossiers`.

Tests du module : `php artisan test modules/Imagerie/Tests`
