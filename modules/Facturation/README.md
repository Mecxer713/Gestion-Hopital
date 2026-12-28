# Facturation

Tarifs, factures, paiements, caisse, conventions et déclaration fiscale.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Facturation` dans `.env`. Ses données restent en base.
- **Modèles** : `Couverture`, `Facture`, `FactureLigne`, `FacturePayeur`, `Paiement`, `ReleveEntreprise`, `SessionCaisse`, `Tarif`, `TauxChange`, `TransactionGoPay`.
- **Services** : `CaisseService`, `ChangeService`, `ConventionService`, `DeclarationFiscaleService`, `FacturationService`, `PaiementGoPayService`, `PayeurService`.
- **Commandes** : `factures:declarer`.
- **Points d'extension ouverts** : `facture.verrou`.
- **Points d'extension utilisés** : `portail`, `rapport.recettes`, `patient.rattachements`, `patient.resume`, `patient.dossier`, `patient.documents`, `tableau`.

Tests du module : `php artisan test modules/Facturation/Tests`
