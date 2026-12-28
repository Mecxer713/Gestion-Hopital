# Admissions

Accueil et admissions : chaque visite ouvre le compte du patient et le place dans la file de son service.

- **Dépend de** : [Patients](../Patients/README.md), [Facturation](../Facturation/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Admissions` dans `.env`. Ses données restent en base.
- **Droits** : `ADMISSIONS`.
- **Modèles** : `Visite`.
- **Services** : `AdmissionService`, `StatistiquesVisites`.
- **Points d'extension ouverts** : `visite.ouverte`.
- **Points d'extension utilisés** : `patient.arrive`, `patient.rattache`, `service.patients`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `etiquettes`, `statistiques`.

Tests du module : `php artisan test modules/Admissions/Tests`
