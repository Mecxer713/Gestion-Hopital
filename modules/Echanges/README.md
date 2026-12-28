# Echanges

API FHIR R4 en lecture seule pour les autres logiciels de santé, avec des accès révocables.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Echanges` dans `.env`. Ses données restent en base.
- **Droits** : `API`.
- **Modèles** : `ClientApi`.
- **Services** : `ServeurFhir`.
- **Points d'extension ouverts** : `fhir`, `patients.refus`, `acces.tracer`.
- **Points d'extension utilisés** : aucun.

Tests du module : `php artisan test modules/Echanges/Tests`
