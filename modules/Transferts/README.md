# Transferts

Envoi du dossier d'un patient à un autre hôpital de la plateforme, avec son accord.

- **Dépend de** : [Patients](../Patients/README.md), [Confidentialite](../Confidentialite/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Transferts` dans `.env`. Ses données restent en base.
- **Droits** : `TRANSFERTS`.
- **Modèles** : `Transfert`.
- **Services** : `StatistiquesTransferts`, `TransfertService`.
- **Points d'extension ouverts** : `patient.dossier`, `acces.tracer`.
- **Points d'extension utilisés** : `patient.rattachements`, `rapport.sanitaire`, `patient.dossier`, `statistiques`.

Tests du module : `php artisan test modules/Transferts/Tests`
