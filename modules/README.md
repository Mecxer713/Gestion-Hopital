# Guide des modules

`php artisan modules` donne la liste, l'état et les dépendances. Le noyau (`app/`) ne connaît aucun module : il fournit les hôpitaux, les comptes, les licences et le chargement.

## Contenu d'un module

```text
modules/Exemple/
  ExempleModule.php       description, dépendances, menu, branchements
  routes.php              pages (connexion et licence vérifiées)
  public.php, api.php     pages sans connexion, API
  config.php              réglages : config('exemple.…')
  Models/ Services/ Http/ Console/ Exports/
  Database/Migrations/    chargées automatiquement
  Pages/ Components/      Vue, importés par @modules/Exemple/…
  views/                  Blade et PDF : exemple::vue
  lang/fr.json, en.json   mots du menu
  Tests/                  php artisan test modules/Exemple
  README.md
```

Seuls `ExempleModule.php` et `README.md` sont obligatoires.

## Créer un module

1. Créez le dossier et sa classe, qui étend `App\Modules\Module`.
2. Ajoutez-la dans `config/modules.php`, après les modules dont elle dépend.
3. Lancez `composer dump-autoload`, puis `php artisan test tests/Unit/ArchitectureTest.php`.

## Règles, vérifiées par les tests

- Un module n'utilise que le code des modules déclarés dans `dependances()`.
- Le noyau n'utilise le code d'aucun module.
- Aucune dépendance en boucle, et deux modèles ne portent jamais le même nom.
- Un modèle qui contient des données d'un hôpital utilise `BelongsToProprietaite`.

## Travailler avec un autre module sans en dépendre

Un module ouvre un point d'extension, les autres y ajoutent leur part dans `demarrer()` :

```php
Extensions::ajouter('patient.dossier', 'exemple', fn (Patient $p, $user, ?int $limite = 50) => [...]);
```

| Point | Sert à |
| --- | --- |
| `patient.dossier` | Ajouter une rubrique au dossier du patient, à sa copie et aux transferts |
| `patient.avis` | Afficher un avertissement en tête du dossier |
| `patient.rattachements` | Suivre la fusion de deux dossiers : à déclarer pour toute table liée à un patient |
| `patient.fusion.refus` | Empêcher une fusion |
| `rapport.activite`, `rapport.sanitaire`, `rapport.recettes`, `rapport.occupation` | Donner des chiffres aux rapports et au tableau du groupe |
| `fhir` | Publier une ressource dans l'API |
| `portail` | Proposer un document au patient |
| `tableau`, `recherche` | Tableau de bord et recherche générale |
| `acces.tracer` | Noter un accès hors d'une page du dossier |
| `sauvegarde.dossiers` | Copier un dossier de fichiers hors du serveur |
| `licence.patients`, `licence.consultations` | Compter l'usage pour la licence |
| `ordonnance.verrou`, `facture.verrou` | Empêcher la modification d'une pièce |

## Arrêter un module

```dotenv
MODULES_DESACTIVES=Maternite,Urgences
```

Puis `php artisan optimize`. Ses pages, son menu et ses chiffres disparaissent ; ses tables et ses données restent, et reviennent si le module est réactivé. Un module nécessaire à un autre, ou obligatoire, ne peut pas être arrêté seul : le logiciel l'indique au démarrage.

© 2026 Mecxer Inc.
