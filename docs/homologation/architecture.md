# Architecture

Application web Laravel 13 (PHP 8.3), pages Vue 3, base PostgreSQL 16. Un module par domaine : voir [le guide des modules](../../modules/README.md).

| Élément | Rôle |
| --- | --- |
| Serveur HTTPS (Caddy ou autre) | Chiffre les échanges avec les postes |
| Application web | Pages, API, PDF |
| File de travaux | Courriels et envois |
| Horloge | Rappels, déclarations à renvoyer, sauvegardes |
| PostgreSQL | Toutes les données, sauf les images |
| Disque privé | Images médicales, jamais servies sans vérifier les droits |
| Stockage extérieur S3 | Copies chiffrées |

Deux installations possibles : un serveur commun à plusieurs hôpitaux, ou [un serveur dans l'hôpital](../../deploiement/local/README.md) qui marche sans Internet.

## Séparation des hôpitaux

Chaque table métier porte l'hôpital propriétaire. Un filtre commun s'applique à toute lecture et à toute écriture : un compte ne peut ni lire ni créer une donnée ailleurs. Les identifiants reçus dans un formulaire sont vérifiés dans le même hôpital. Seul un transfert, avec l'accord du patient, copie un dossier vers un autre établissement.

## Interopérabilité

HL7 FHIR R4 pour l'API, CIM-10 pour les diagnostics, DICOM, JPEG, PNG et PDF pour l'imagerie, JSON et PDF pour la copie remise au patient, Excel pour les rapports.
