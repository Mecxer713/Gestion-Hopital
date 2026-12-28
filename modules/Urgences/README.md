# Urgences

Accueil des urgences et des consultations : tri par gravité, file d'attente et écran d'appel.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Urgences` dans `.env`. Ses données restent en base.
- **Modèles** : `Passage`.
- **Services** : `FileAttenteService`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `fhir`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `rapport.sanitaire`.

Tests du module : `php artisan test modules/Urgences/Tests`
