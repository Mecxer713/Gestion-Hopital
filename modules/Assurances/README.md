# Assurances

Tiers payant : vérification des droits, accords préalables, transmission des relevés aux payeurs, rejets et suivi des remboursements.

- **Dépend de** : [Facturation](../Facturation/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Assurances` dans `.env`. Ses données restent en base.
- **Droits** : `PRISES_EN_CHARGE`, `TRANSMISSIONS`.
- **Modèles** : `ConnexionPayeur`, `PriseEnCharge`, `Rejet`, `Transmission`, `VerificationDroits`.
- **Services** : `TransmissionService`.
- **Points d'extension ouverts** : aucun.
- **Points d'extension utilisés** : `couverture.refusee`, `releve.verrou`, `patient.rattachements`, `patient.dossier`.

Tests du module : `php artisan test modules/Assurances/Tests`
