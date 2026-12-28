# Stock

Produits, lots et péremptions, fournisseurs, commandes et réceptions.

- **Dépend de** : aucun autre module.
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Stock` dans `.env`. Ses données restent en base.
- **Droits** : `PRODUITS`, `FOURNISSEURS`, `COMMANDES`, `RECEPTIONS`.
- **Modèles** : `Commande`, `Fournisseur`, `LotProduit`, `MouvementStock`, `Produit`, `Reception`.
- **Services** : `StatistiquesStock`, `StockService`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `tableau`, `etiquettes`, `statistiques`.

Tests du module : `php artisan test modules/Stock/Tests`
