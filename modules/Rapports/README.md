# Rapports

Rapport mensuel. Chaque module actif y ajoute ses chiffres.

- **Dépend de** : [Facturation](../Facturation/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Rapports` dans `.env`. Ses données restent en base.
- **Droits** : `RAPPORTS`.
- **Modèles** : aucun.
- **Services** : `RapportService`.
- **Points d'extension ouverts** : `rapport.activite`, `rapport.occupation`.
- **Points d'extension utilisés** : aucun.

Tests du module : `php artisan test modules/Rapports/Tests`
