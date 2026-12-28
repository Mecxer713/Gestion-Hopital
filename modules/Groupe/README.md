# Groupe

Groupes d'hôpitaux et tableau de bord commun, limité à des totaux.

- **Dépend de** : aucun autre module.
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Groupe` dans `.env`. Ses données restent en base.
- **Droits** : `GROUPES`.
- **Modèles** : `Groupe`.
- **Services** : `TableauGroupeService`.
- **Points d'extension ouverts** : `rapport.activite`, `rapport.recettes`, `rapport.occupation`.
- **Points d'extension utilisés** : aucun.

Tests du module : `php artisan test modules/Groupe/Tests`
