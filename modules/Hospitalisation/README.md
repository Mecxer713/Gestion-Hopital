# Hospitalisation

Chambres, admissions, transferts, sorties et facturation du séjour.

- **Dépend de** : [Patients](../Patients/README.md), [Soins](../Soins/README.md), [Facturation](../Facturation/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Hospitalisation` dans `.env`. Ses données restent en base.
- **Droits** : `CHAMBRES`, `HEBERGEMENTS`.
- **Modèles** : `Chambre`, `Hebergement`, `SejourChambre`.
- **Services** : `HebergementService`, `StatistiquesHospitalisation`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `fhir`, `compte.provisoire`, `service.patients`, `patient.rattache`, `patient.rattachements`, `patient.fusion.refus`, `patient.dossier`, `tableau`, `rapport.activite`, `rapport.sanitaire`, `rapport.occupation`, `statistiques`.

Tests du module : `php artisan test modules/Hospitalisation/Tests`
