# Patients

Dossier unique du patient, recherche, doublons et entreprises de rattachement.

- **Dépend de** : aucun autre module.
- **Désactivable** : non, le logiciel en a besoin.
- **Droits** : `PATIENTS`, `ANTECEDENTS`.
- **Modèles** : `Entreprise`, `Patient`.
- **Services** : `PatientService`, `StatistiquesPatients`.
- **Points d'extension ouverts** : `patient.consentement`, `patient.fusion.refus`, `patient.rattachements`, `patient.documents`, `patient.resume`, `patient.dossier`, `patient.avis`, `patient.champs`.
- **Points d'extension utilisés** : `fhir`, `licence.patients`, `tableau`, `recherche`, `rapport.activite`, `etiquettes`, `statistiques`.

Tests du module : `php artisan test modules/Patients/Tests`
