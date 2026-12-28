# Agenda

Rendez-vous, rappels par e-mail et SMS, planning du personnel et absences.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Agenda` dans `.env`. Ses données restent en base.
- **Modèles** : `Garde`, `RendezVous`.
- **Services** : aucun.
- **Commandes** : `rendezvous:rappels`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `patient.rattachements`, `patient.dossier`, `rapport.activite`.

Tests du module : `php artisan test modules/Agenda/Tests`
