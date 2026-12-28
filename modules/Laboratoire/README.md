# Laboratoire

Examens, modèles d'examens, résultats et valeurs hors norme.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Laboratoire` dans `.env`. Ses données restent en base.
- **Droits** : `LABO`, `MODELES_LABO`.
- **Modèles** : `ExamenLabo`, `ModeleExamen`, `ModeleExamenParametre`, `ResultatLabo`.
- **Services** : `StatistiquesLaboratoire`.
- **Points d'extension ouverts** : `acte.realise`.
- **Points d'extension utilisés** : `facturation.declencheurs`, `portail`, `fhir`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `etiquettes`, `documents`, `statistiques`.

Tests du module : `php artisan test modules/Laboratoire/Tests`
