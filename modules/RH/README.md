# RH

Contrats du personnel et congés. Un congé accordé bloque les rendez-vous et les interventions.

- **Dépend de** : [Administration](../Administration/README.md), [Agenda](../Agenda/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=RH` dans `.env`. Ses données restent en base.
- **Droits** : `CONTRATS`, `CONGES`.
- **Modèles** : `Conge`, `Contrat`.
- **Services** : `CongeService`, `StatistiquesPersonnel`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `statistiques`.

Tests du module : `php artisan test modules/RH/Tests`
