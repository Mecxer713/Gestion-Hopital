# Impression

Étiquettes dessinées par chaque hôpital, imprimantes par poste, par module ou par document, journal des impressions.

- **Dépend de** : aucun autre module.
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Impression` dans `.env`. Ses données restent en base.
- **Droits** : `ETIQUETTES`, `IMPRIMANTES`.
- **Modèles** : `Affectation`, `Impression`, `Imprimante`, `ModeleEtiquette`, `Poste`.
- **Services** : `Code128`, `EtiquetteService`, `Reseau`.
- **Points d'extension ouverts** : `etiquettes`, `acces.tracer`, `documents`.
- **Points d'extension utilisés** : aucun.

Tests du module : `php artisan test modules/Impression/Tests`
