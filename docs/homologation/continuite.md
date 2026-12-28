# Continuité et reprise d'activité

## Objectifs proposés

| | Objectif | Moyen |
| --- | --- | --- |
| Perte de données maximale (RPO) | 24 heures pour la base, 1 heure pour les images | Sauvegarde chaque nuit à 2 h, copie des images chaque heure |
| Durée d'arrêt maximale (RTO) | 4 heures | Serveur de rechange et procédure ci-dessous |

Pour perdre moins d'une journée, ajoutez l'archivage continu de PostgreSQL (WAL) ou plusieurs sauvegardes par jour. **Ces durées sont des cibles** : chaque hôpital doit les vérifier par un exercice.

## Continuité

| Panne | Conséquence | Conduite |
| --- | --- | --- |
| Internet coupé | Aucune sur le serveur local. SMS et GoPay arrêtés | Encaisser en espèces ; les déclarations repartent seules |
| Électricité coupée | Arrêt après l'onduleur | Groupe électrogène, puis redémarrage automatique |
| Un poste en panne | Aucune | Utiliser un autre poste |
| Serveur en panne | Arrêt | Fiches papier, puis reprise et ressaisie |

Gardez dans chaque service un lot de fiches papier : admission, tri, ordonnance, caisse.

## Reprise sur un nouveau serveur

1. Installez le logiciel selon [le guide](../../deploiement/local/README.md), avec le fichier `.env` gardé hors du serveur.
2. Récupérez la dernière sauvegarde `sauvegardes/base-….dump.enc` du stockage extérieur.
3. Déchiffrez-la et restaurez-la avec les commandes du [README](../../README.md), section Sauvegardes.
4. Déchiffrez les images de `sauvegardes/fichiers` avec la même commande `openssl`, puis remettez-les dans `storage/app/private`.
5. Vérifiez le nombre de patients et de factures, puis ouvrez l'accès aux équipes.
6. Ressaisissez les fiches papier.

## Preuves

- Chaque dimanche, la dernière sauvegarde est restaurée dans une base d'essai et ses lignes sont comptées. Un échec prévient l'adresse `ALERTE_EMAIL`.
- Exercice complet deux fois par an. Notez ici la date, la durée réelle et le responsable.

| Date | Site | Durée | Résultat | Responsable |
| --- | --- | --- | --- | --- |
| | | | | |
