# Sécurité

## Mesures en place

| Risque | Mesure |
| --- | --- |
| Vol de mot de passe | Hachage bcrypt, double authentification, blocage après plusieurs essais, comptes créés par l'administrateur |
| Accès non autorisé | Sept rôles, droits vérifiés par le serveur à chaque adresse, champs médicaux retirés pour les rôles non soignants |
| Mélange entre hôpitaux | Filtre commun, essayé par des tests automatiques |
| Consultation abusive | Journal des accès au dossier : qui, quand, quoi. Il ne se modifie pas dans le logiciel |
| Modification cachée | Journal d'audit avec l'ancienne et la nouvelle valeur ; une facture émise s'annule par un avoir |
| Interception | HTTPS à installer en production, cookies réservés à HTTPS dès que `APP_URL` est en HTTPS |
| Vol des sauvegardes | Chiffrement AES-256 avant l'envoi, mot de passe gardé hors du serveur |
| Vol du serveur | Chiffrement du disque, à activer à l'installation |
| Fichier piégé | Contenu vérifié, disque privé, téléchargement contrôlé |
| Vol d'un jeton d'API ou d'un lien | Seule l'empreinte est gardée ; durée limitée ; coupure immédiate |
| Dossier transféré | Chiffré dans la base, visible des deux hôpitaux seulement |

## Tests réalisés

- Tests automatiques sur PostgreSQL et SQLite à chaque proposition de code : rôles, séparation des hôpitaux, paiements, API, liens patients.
- Recherche de failles connues dans les bibliothèques : `composer audit` et `npm audit`.

## Reste à faire

- Test d'intrusion par un prestataire indépendant.
- Mise à jour mensuelle des bibliothèques et du système, avec un responsable nommé.

## En cas d'incident

1. Couper l'accès : désactiver le compte, le jeton d'API ou le lien concerné, ou arrêter le serveur.
2. Conserver les journaux et une copie de la base avant toute réparation.
3. Établir avec le journal des accès la liste des patients touchés.
4. Prévenir la direction de l'hôpital, puis les autorités et les patients selon la loi.
5. Changer `APP_KEY` seulement avec Mecxer Inc. : les transferts et les secrets de double authentification sont chiffrés avec elle.
