# Facturation

Tarifs, factures, paiements, caisse, conventions et déclaration fiscale.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Facturation` dans `.env`. Ses données restent en base.
- **Modèles** : `Facture`, `FactureLigne`, `Paiement`, `ReleveEntreprise`, `SessionCaisse`, `Tarif`, `TransactionGoPay`.
- **Services** : `CaisseService`, `ConventionService`, `DeclarationFiscaleService`, `FacturationService`, `PaiementGoPayService`.
- **Points d'extension ouverts** : `facture.verrou`.
- **Points d'extension utilisés** : `patient.rattachements`, `patient.documents`, `patient.dossier`, `tableau`.

Tests du module : `php artisan test modules/Facturation/Tests`
