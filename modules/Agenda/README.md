# Agenda

Rendez-vous, rappels par e-mail et SMS, planning du personnel et absences.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Agenda` dans `.env`. Ses données restent en base.
- **Droits** : `RENDEZVOUS`, `PLANNING`.
- **Modèles** : `Garde`, `RendezVous`.
- **Services** : `StatistiquesRendezVous`.
- **Commandes** : `rendezvous:rappels`.
- **Points d'extension ouverts** : `patient.arrive`, `visite.ouverte`.
- **Points d'extension utilisés** : `personne.occupee`, `salle.occupee`, `patient.rattache`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `statistiques`.

Tests du module : `php artisan test modules/Agenda/Tests`
