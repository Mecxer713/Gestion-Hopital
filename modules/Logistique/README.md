# Logistique

Équipements et maintenance biomédicale, demandes de consommables des services servies par le stock.

- **Dépend de** : [Stock](../Stock/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Logistique` dans `.env`. Ses données restent en base.
- **Droits** : `EQUIPEMENTS`, `MAINTENANCES`, `DEMANDES_MATERIEL`.
- **Modèles** : `DemandeMateriel`, `Equipement`, `Maintenance`.
- **Services** : `StatistiquesEquipements`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `etiquettes`, `statistiques`.

Tests du module : `php artisan test modules/Logistique/Tests`
