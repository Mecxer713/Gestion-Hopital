# Administration

Agents, utilisateurs, paramètres, hôpitaux, licences et journal d'audit.

- **Dépend de** : aucun autre module.
- **Désactivable** : non, le logiciel en a besoin.
- **Droits** : `AGENTS`, `SERVICES`, `UTILISATEURS`, `ROLES`, `PARAMETRES`, `LICENCE`, `AUDIT`, `HOPITAUX`, `LICENCES`.
- **Modèles** : `Agent`.
- **Services** : `AttributionService`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `recherche`.

Tests du module : `php artisan test modules/Administration/Tests`
