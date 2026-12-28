# Urgences

Accueil des urgences et des consultations : tri par gravité, file d'attente et écran d'appel.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Urgences` dans `.env`. Ses données restent en base.
- **Droits** : `URGENCES`.
- **Modèles** : `Passage`.
- **Services** : `FileAttenteService`, `StatistiquesUrgences`.
- **Points d'extension ouverts** : `patient.arrive`.
- **Points d'extension utilisés** : `fhir`, `visite.ouverte`, `patient.rattache`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `rapport.sanitaire`, `statistiques`.

Tests du module : `php artisan test modules/Urgences/Tests`
