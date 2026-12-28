# Soins

Consultations, fiches médicales, ordonnances et alerte d'allergie.

- **Dépend de** : [Patients](../Patients/README.md), [Stock](../Stock/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Soins` dans `.env`. Ses données restent en base.
- **Modèles** : `Consultation`, `Fiche`, `Ordonnance`, `OrdonnanceLigne`.
- **Services** : `AllergieService`, `OrdonnanceService`.
- **Points d'extension ouverts** : `ordonnance.verrou`.
- **Points d'extension utilisés** : `fhir`, `licence.consultations`, `patient.rattachements`, `patient.documents`, `patient.dossier`, `tableau`, `recherche`, `rapport.activite`.

Tests du module : `php artisan test modules/Soins/Tests`
