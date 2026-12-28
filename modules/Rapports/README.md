# Rapports

Rapport mensuel et rapports médicaux. Chaque module actif y ajoute ses chiffres.

- **Dépend de** : [Facturation](../Facturation/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Rapports` dans `.env`. Ses données restent en base.
- **Droits** : `RAPPORTS`, `RAPPORTS_MEDICAUX` (`READ` lire, `EXPORT` Excel et PDF, `STAFF` activité de chaque soignant). Chaque rapport demande aussi le droit de lecture de son module.
- **Modèles** : aucun.
- **Services** : `RapportMedicalService`, `RapportService`.
- **Points d'extension ouverts** : `rapport.activite`, `rapport.occupation`, `statistiques`.
- **Points d'extension utilisés** : aucun.

Tests du module : `php artisan test modules/Rapports/Tests`
