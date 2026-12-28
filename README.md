# MedicarePro, gestion hospitalière

Logiciel de gestion pour un ou plusieurs hôpitaux. Chaque établissement ne voit que ses propres données.

**Auteur : Mecxer Inc.** © 2026 Mecxer Inc.

## Modules

Le logiciel est découpé en vingt modules, dans `modules/`. Chacun a son code, ses pages, ses tests et son README, et peut évoluer seul. Le guide : [modules/README.md](modules/README.md).

- Patients, fiches médicales, consultations, ordonnances (PDF), laboratoire et résultats
- Dossier unique par patient : historique, allergies et antécédents, recherche de doublons
- Agenda des rendez-vous, avec rappels par e-mail et par SMS
- Planning du personnel : services, gardes et absences
- Chambres et hospitalisations (admission, transfert, sortie), séjour facturé à la sortie
- Tarifs, factures détaillées, acomptes et reçus, caisse par agent, paiement en espèces ou par GoPay, déclaration KongoFiscal
- Conventions avec les entreprises et relevés mensuels
- Rapport mensuel d'activité et de recettes (Excel)
- Pharmacie : délivrance des ordonnances, lots et péremptions, fournisseurs, commandes, réceptions et alertes de stock
- Avoirs, taxe par prestation, plusieurs payeurs par facture, caisse en francs et en dollars
- Urgences et file d'attente avec écran d'appel, maternité, imagerie, diagnostics codés (CIM-10) et rapport sanitaire
- Transfert d'un dossier vers un autre hôpital, API FHIR en lecture seule, liens protégés pour les patients
- Identifiant national de santé, accords du patient, journal des accès aux dossiers
- Groupes d'hôpitaux avec un tableau de bord commun
- Agents, journal d'audit, licences et gestion de la plateforme

## Technologies

PHP 8.3, Laravel 13, PostgreSQL, Inertia 2, Vue 3, Tailwind CSS 3, Vite 8.

## Installation locale

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

Pour PostgreSQL, créez la base puis renseignez `DB_PASSWORD` dans `.env` :

```sql
CREATE ROLE gestion_hopital LOGIN PASSWORD 'votre-mot-de-passe';
CREATE DATABASE gestion_hopital OWNER gestion_hopital;
```

Pour un essai rapide sans serveur de base de données, mettez `DB_CONNECTION=sqlite`, retirez les autres lignes `DB_` et créez le fichier `database/database.sqlite`.

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Hors production, `--seed` crée des hôpitaux et des patients fictifs. Les comptes de démonstration s'affichent dans la console.

## Mise en production

Pour un serveur placé dans l'hôpital, qui marche sans Internet, suivez plutôt [deploiement/local/README.md](deploiement/local/README.md).

1. L'extension PHP `pdo_pgsql` est requise.
2. Dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en HTTPS, les accès PostgreSQL et l'envoi d'e-mails (`MAIL_*`). Pour une base distante, `DB_SSLMODE=require`.
3. Sauvegardez la base (`pg_dump`) avant chaque mise à jour, puis :

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force   # première installation
php artisan optimize
```

4. Laissez tourner `php artisan queue:work` (avec Supervisor ou systemd) : il envoie les rappels de rendez-vous par e-mail.
5. Ajoutez une ligne cron, avec le compte qui fait tourner PHP. Elle lance les SMS et les sauvegardes :

```cron
* * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1
```

### Après une mise à jour depuis une version sans modules

Videz la file d'attente avant la mise à jour (`php artisan queue:work --stop-when-empty`) : les tâches en attente portent les anciens noms de classes. Lancez ensuite `composer dump-autoload` et `php artisan optimize`. Les données existantes sont reprises par `php artisan migrate --force`.

### Après une mise à jour depuis une version sans caisse ni tarifs

Les anciennes factures, ordonnances et quantités en stock sont reprises automatiquement. Il reste à renseigner les tarifs, le prix par jour des chambres et le taux de prise en charge des entreprises (0 % au départ).

### Sauvegardes

Les outils `pg_dump`, `pg_restore` (même version que le serveur PostgreSQL ou plus récente) et `openssl` doivent être installés.

1. Dans `.env` : `SAUVEGARDE_ACTIVE=true` et `SAUVEGARDE_MOT_DE_PASSE` (16 caractères au moins). **Gardez ce mot de passe hors du serveur** : sans lui, aucune sauvegarde n'est récupérable.
2. Pour une copie hors du serveur, renseignez les variables `AWS_*` d'un stockage compatible S3 et `SAUVEGARDE_DISQUE=s3`.
3. Créez une fois la base du test de restauration : `createdb -O gestion_hopital gestion_hopital_restauration`.
4. Vérifiez : `php artisan sauvegarde:base` puis `php artisan sauvegarde:tester`.

La sauvegarde part chaque nuit à 2 h. Chaque dimanche, la dernière est restaurée dans la base de test, qui est ensuite vidée. Les images médicales sont chiffrées puis copiées hors du serveur chaque heure ; les logos (`storage/app/public`) ne sont pas inclus.

Pour restaurer à la main dans une base neuve :

```bash
export SAUVEGARDE_CLE='le mot de passe'
openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -pass env:SAUVEGARDE_CLE -in base-AAAA-MM-JJ_HHMMSS.dump.enc -out base.dump
pg_restore --no-owner --no-privileges --dbname=nouvelle_base base.dump
```

### Premier compte SuperAdmin

L'inscription publique est désactivée. Créez le premier compte avec `php artisan tinker` :

```php
$u = App\Models\User::create(['name' => 'Administrateur', 'email' => 'vous@exemple.cd', 'password' => 'un-mot-de-passe-long']);
$u->assignRole('SuperAdmin');
```

## Configuration

| Variable | Rôle |
| --- | --- |
| `REGISTRATION_ENABLED` | Inscription publique, `false` par défaut |
| `GOPAY_*` | Paiement mobile et par carte |
| `KONGO_*` | Déclaration fiscale KongoFiscal |
| `MODULES_DESACTIVES` | Modules à arrêter, séparés par des virgules |
| `IMAGERIE_TAILLE_MAX`, `PORTAIL_JOURS` | Taille des images en Mo, durée des liens patients en jours |
| `TRUSTED_PROXIES` | Serveurs HTTPS placés devant l'application |
| `SAUVEGARDE_*` | Sauvegardes automatiques, voir plus haut |
| `ALERTE_EMAIL` | Adresse prévenue d'une erreur, sans donnée de patient. Une même erreur : une fois par heure |
| `SMS_*` | Rappels par SMS. `SMS_DRIVER=log` pour essayer, `http` pour un fournisseur qui accepte du JSON avec un jeton Bearer ; `SMS_CHAMP_DESTINATAIRE`, `SMS_CHAMP_MESSAGE` et `SMS_CHAMP_EXPEDITEUR` changent le nom des champs |
| `APP_TIMEZONE` | Fuseau horaire, `Africa/Kinshasa` par défaut dans `.env.example` |

## Rôles

| Rôle | Accès |
| --- | --- |
| SuperAdmin | Toute la plateforme, après avoir choisi un hôpital |
| Admin | Tout son hôpital, y compris agents, paramètres et licence |
| Médecin | Dossiers médicaux, laboratoire, agenda, hospitalisation |
| Infirmier | Dossiers médicaux, laboratoire, hospitalisation, agenda en lecture |
| Réceptionniste | Patients, agenda, chambres et hospitalisations, facturation |
| Comptable | Patients, facturation, tarifs, caisse, entreprises et rapports |
| Pharmacien | Délivrance des ordonnances, stock et lots, planning en lecture |

Un directeur de groupe n'est pas un rôle : le SuperAdmin désigne des comptes existants, dans Groupes d'hôpitaux. Ils voient des totaux, jamais les dossiers des autres hôpitaux.

## Homologation

Le dossier de candidature du système d'information hospitalier est préparé dans [docs/homologation](docs/homologation/README.md).

## Tests

```bash
php artisan test
```

Les tests utilisent SQLite en mémoire. Pour les lancer sur PostgreSQL, avec une base **réservée aux tests** car elle est vidée :

```bash
DB_CONNECTION=pgsql DB_DATABASE=gestion_hopital_test php artisan test
```
