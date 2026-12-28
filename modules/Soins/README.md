# Soins

Consultations, fiches médicales, ordonnances et alerte d'allergie.

- **Dépend de** : [Patients](../Patients/README.md), [Stock](../Stock/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Soins` dans `.env`. Ses données restent en base.
- **Droits** : `DMI`, `CONSTANTES`, `ORDONNANCES`.
- **Modèles** : `Consultation`, `Fiche`, `Ordonnance`, `OrdonnanceLigne`.
- **Services** : `AllergieService`, `OrdonnanceService`, `StatistiquesConsultations`.
- **Points d'extension ouverts** : `ordonnance.verrou`, `acte.realise`.
- **Points d'extension utilisés** : `facturation.declencheurs`, `fhir`, `licence.consultations`, `patient.rattachements`, `patient.documents`, `patient.dossier`, `tableau`, `recherche`, `rapport.activite`, `documents`, `statistiques`.

Tests du module : `php artisan test modules/Soins/Tests`
