# Laboratoire

Examens, modèles d'examens, résultats et valeurs hors norme.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Laboratoire` dans `.env`. Ses données restent en base.
- **Modèles** : `ExamenLabo`, `ModeleExamen`, `ModeleExamenParametre`, `ResultatLabo`.
- **Services** : aucun.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `portail`, `fhir`, `patient.rattachements`, `patient.dossier`, `rapport.activite`.

Tests du module : `php artisan test modules/Laboratoire/Tests`
