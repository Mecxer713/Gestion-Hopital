# Pharmacie

Délivrance des ordonnances : sortie du stock et facture prête pour la caisse.

- **Dépend de** : [Soins](../Soins/README.md), [Stock](../Stock/README.md), [Facturation](../Facturation/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Pharmacie` dans `.env`. Ses données restent en base.
- **Droits** : `DELIVRANCES`.
- **Modèles** : `Delivrance`.
- **Services** : `DelivranceService`, `StatistiquesDelivrances`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `ordonnance.verrou`, `facture.verrou`, `etiquettes`, `statistiques`.

Tests du module : `php artisan test modules/Pharmacie/Tests`
