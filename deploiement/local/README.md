# Serveur dans l'hôpital

Le logiciel tourne sur un ordinateur de l'hôpital. Les postes y accèdent par le réseau interne : une coupure d'Internet n'arrête ni les soins, ni la caisse.

## Ce qui marche sans Internet

| Fonction | Sans Internet |
| --- | --- |
| Dossiers, soins, laboratoire, imagerie, pharmacie, caisse en espèces, rapports, PDF | Oui |
| Sauvegarde chiffrée sur le serveur | Oui |
| Copie de la sauvegarde hors de l'hôpital | Reprise chaque heure, dès le retour d'Internet |
| Déclaration KongoFiscal | L'échec est noté, puis repris chaque heure |
| Paiement GoPay, SMS, courriels | Non |

Ce n'est pas une synchronisation entre deux serveurs. L'hôpital travaille sur ce seul serveur, et la copie extérieure sert à tout restaurer après une panne, un vol ou un incendie.

## Matériel conseillé

Un ordinateur 64 bits avec 4 cœurs, 8 Go de mémoire et deux disques SSD en miroir, un onduleur, et une adresse fixe dans le réseau. Prévoyez plus de disque si vous gardez des images de scanner. Chiffrez le disque : il contient des dossiers médicaux.

## Installation

Installez Docker avec Compose, puis :

```bash
cd deploiement/local
cp .env.example .env
docker compose build
docker compose run --rm --no-deps --entrypoint php web artisan key:generate --show
```

1. Dans `.env`, mettez la clé affichée dans `APP_KEY`, puis remplissez `DB_PASSWORD`, `SAUVEGARDE_MOT_DE_PASSE` et `HOPITAL_HOTE`.
2. **Gardez une copie de ce fichier `.env` hors du serveur**, par exemple dans un coffre. Sans lui, aucune sauvegarde ne peut être relue.
3. Dans le DNS du réseau (souvent la box ou le routeur), faites pointer `HOPITAL_HOTE` vers l'adresse du serveur.
4. Démarrez :

```bash
docker compose up -d --wait
docker compose logs web | grep -A1 "Comptes créés"   # mot de passe de départ, affiché une seule fois
```

5. Connectez-vous, changez les adresses et les mots de passe des deux comptes de départ, puis activez la double authentification.
6. Installez sur chaque poste le certificat du serveur, pour que le navigateur reconnaisse l'adresse :

```bash
docker compose cp acces:/data/caddy/pki/authorities/local/root.crt certificat-hopital.crt
```

## Vérifier les sauvegardes

```bash
docker compose exec -u www-data web php artisan sauvegarde:base
docker compose exec -u www-data web php artisan sauvegarde:tester
```

Remplissez `SAUVEGARDE_DISQUE=s3` et les variables `AWS_*` pour la copie extérieure, chiffrée avant l'envoi. Sans elle, un vol du serveur fait tout perdre.

## Mettre à jour

```bash
docker compose exec -u www-data web php artisan sauvegarde:base
git pull
docker compose build
docker compose up -d --wait
```

La base est mise à jour au démarrage. N'utilisez jamais `docker compose down -v` : l'option `-v` efface les données.

© 2026 Mecxer Inc.
