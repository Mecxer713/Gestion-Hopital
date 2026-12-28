# MedicarePro, gestion hospitalière

Logiciel de gestion pour un ou plusieurs hôpitaux. Chaque établissement ne voit que ses propres données.

**Auteur : Mecxer Inc.** © 2026 Mecxer Inc.

## Modules

- Patients, fiches médicales, consultations, ordonnances (PDF), laboratoire et résultats
- Agenda des rendez-vous, avec rappels par e-mail
- Chambres et hospitalisations (admission, transfert, sortie)
- Facturation (PDF, Excel), paiement en espèces ou par GoPay, déclaration KongoFiscal
- Pharmacie : produits, fournisseurs, commandes, réceptions et alertes de stock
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

4. Laissez tourner `php artisan queue:work` (avec Supervisor ou systemd) : il envoie les rappels de rendez-vous.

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
| `APP_TIMEZONE` | Fuseau horaire, `Africa/Kinshasa` par défaut dans `.env.example` |

## Rôles

| Rôle | Accès |
| --- | --- |
| SuperAdmin | Toute la plateforme, après avoir choisi un hôpital |
| Admin | Tout son hôpital, y compris agents, paramètres et licence |
| Médecin | Dossiers médicaux, laboratoire, agenda, hospitalisation |
| Infirmier | Dossiers médicaux, laboratoire, hospitalisation, agenda en lecture |
| Réceptionniste | Patients, agenda, chambres et hospitalisations, facturation |
| Comptable | Patients et facturation |

## Tests

```bash
php artisan test
```

Les tests utilisent SQLite en mémoire. Pour les lancer sur PostgreSQL, avec une base **réservée aux tests** car elle est vidée :

```bash
DB_CONNECTION=pgsql DB_DATABASE=gestion_hopital_test php artisan test
```
