# Imagerie

Demandes de radiographie, échographie et scanner, images et comptes rendus.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Imagerie` dans `.env`. Ses données restent en base.
- **Droits** : `IMAGERIE`.
- **Modèles** : `DemandeImagerie`, `ImageImagerie`.
- **Services** : `ImageService`.
- **Points d'extension ouverts** : `acte.realise`.
- **Points d'extension utilisés** : `facturation.declencheurs`, `salle.occupee`, `fhir`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `sauvegarde.dossiers`, `etiquettes`, `documents`.

Tests du module : `php artisan test modules/Imagerie/Tests`
