# Bloc

Bloc opératoire : planning des salles et des équipes, liste de contrôle de l'OMS, suivi avant et après l'opération.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Bloc` dans `.env`. Ses données restent en base.
- **Droits** : `BLOC`, `SALLES_BLOC`.
- **Modèles** : `Intervention`, `SalleBloc`.
- **Services** : `BlocService`, `StatistiquesBloc`.
- **Points d'extension ouverts** : `acte.realise`.
- **Points d'extension utilisés** : `personne.occupee`, `salle.occupee`, `patient.rattache`, `facturation.declencheurs`, `patient.rattachements`, `patient.dossier`, `rapport.activite`, `statistiques`.

Tests du module : `php artisan test modules/Bloc/Tests`
