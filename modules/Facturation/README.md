# Facturation

Tarifs, factures, paiements, caisse, conventions et déclaration fiscale.

- **Dépend de** : [Patients](../Patients/README.md).
- **Désactivable** : oui, avec `MODULES_DESACTIVES=Facturation` dans `.env`. Ses données restent en base.
- **Droits** : `FACTURES`, `COMPTES`, `PAIEMENTS`, `AVOIRS`, `CAISSE`, `TARIFS`, `PAYEURS`, `COUVERTURES`, `RELEVES`.
- **Modèles** : `ActeFacturable`, `ComptePatient`, `Couverture`, `Facture`, `FactureLigne`, `FacturePayeur`, `Paiement`, `ReleveEntreprise`, `SessionCaisse`, `Tarif`, `TauxChange`, `TransactionGoPay`.
- **Services** : `CaisseService`, `ChangeService`, `CompteService`, `ConventionService`, `DeclarationFiscaleService`, `FacturationService`, `PaiementGoPayService`, `PayeurService`, `StatistiquesRecettes`.
- **Commandes** : `factures:declarer`.
- **Points d'extension ouverts** : `facture.verrou`, `couverture.refusee`, `releve.verrou`, `facturation.declencheurs`, `compte.provisoire`.
- **Points d'extension utilisés** : `acte.realise`, `acte.annule`, `patient.rattachements`, `patient.dossier`, `portail`, `rapport.recettes`, `patient.resume`, `patient.documents`, `tableau`, `documents`, `statistiques`.

Tests du module : `php artisan test modules/Facturation/Tests`
