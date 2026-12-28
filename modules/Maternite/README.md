# Maternite

Suivi des grossesses, visites avant et après la naissance, accouchements et dossiers des nouveau-nés.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Maternite` dans `.env`. Ses données restent en base.
- **Droits** : `MATERNITE`.
- **Modèles** : `Accouchement`, `Grossesse`, `NouveauNe`, `SuiviGrossesse`.
- **Services** : `MaterniteService`, `StatistiquesMaternite`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `patient.rattachements`, `patient.fusion.refus`, `patient.avis`, `patient.dossier`, `rapport.activite`, `rapport.sanitaire`, `statistiques`.

Tests du module : `php artisan test modules/Maternite/Tests`
