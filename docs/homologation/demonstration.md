# Bac à sable et démonstration

## Installer le bac à sable

Suivez l'installation locale du [README](../../README.md) avec `APP_ENV=local`. `php artisan migrate --seed` crée des hôpitaux et des patients fictifs. N'y mettez **jamais** de vrai dossier. Pour l'évaluateur, créez un jeton d'API limité à la durée de l'examen.

## Scénario de vingt minutes

1. **Accueil.** Enregistrer une arrivée aux urgences, montrer l'écran d'appel sans nom.
2. **Tri.** Donner un niveau et des constantes ; la file se réordonne.
3. **Consultation.** Poser un diagnostic codé à déclarer ; montrer l'alerte d'allergie à la prescription.
4. **Laboratoire et imagerie.** Saisir un résultat hors norme, déposer une image, signer le compte rendu.
5. **Pharmacie et caisse.** Délivrer l'ordonnance, encaisser en francs une facture en dollars, émettre un avoir.
6. **Transfert.** Noter l'accord du patient, envoyer le dossier, l'accepter dans l'autre hôpital.
7. **Droits.** Se connecter en réceptionniste : les données médicales ne sont pas visibles.
8. **Traces.** Ouvrir le journal des accès du patient et retrouver les étapes ci-dessus.
9. **API.** Lire `metadata`, puis les résultats du patient avec le jeton.
10. **Pilotage.** Exporter le rapport sanitaire du mois et montrer le tableau du groupe.
11. **Reprise.** Lancer `php artisan sauvegarde:base`, puis `php artisan sauvegarde:tester`.
