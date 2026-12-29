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

## Droits

Le module déclare ses droits dans `droits()` : libellé, actions et rôles de départ. `clinique` les cache au SuperAdmin, `sauf_admin` retire une action à l'Admin.

```php
'EXEMPLE' => ['libelle' => 'Exemple', 'actions' => ['READ' => 'Consulter', 'VALIDATE' => 'Valider'], 'roles' => ['Médecin' => 'READ VALIDATE']],
```

- Routes : `Acces::ressource('exemples', …, 'EXEMPLE', [...])` ou `->middleware('can:EXEMPLE:VALIDATE')`. Un test refuse une page sans droit.
- Pages : `peut('EXEMPLE:VALIDATE')`, `peutRoute('exemples.store')` ou `v-peut`. `Bouton` se cache seul si son lien est interdit.
- Prévenir les bonnes personnes : `app(Droits::class)->personnes('EXEMPLE:VALIDATE', $hopital)`.

Exporter et importer sont deux droits à part, `EXPORT` et `IMPORT`. Le bouton n'apparaît qu'aux personnes qui l'ont.

Un acte à facturer s'annonce avec `Acte::realise(...)` et s'annule avec `Acte::annule(...)`. La facturation l'inscrit au compte du patient si elle est active.

## Listes : filtres, pages, Excel

```php
return Tableau::de(Tarif::query()->latest(), 'TARIFS')
    ->chercher('Prestation', 'libelle')
    ->choix('categorie', 'Service', Listes::toutes('facturation.categories'))
    ->excel('tarifs', ['Prestation' => 'libelle', 'Prix' => 'prix'])
    ->importer('tarifs.import')
    ->rendre('Facturation/Tarifs', 'tarifs');
```

La page affiche le résultat avec `TableauSimple` ou `DataTable` et `:outils="outils"`. L'export reprend les filtres choisis. Un import étend `App\Support\Import`, reprend les règles du formulaire et se branche avec `Acces::import(...)` : une seule ligne fausse et rien n'est enregistré.

## Listes de choix

Une liste déroulante se déclare dans `listes()` du module ; chaque hôpital la complète ensuite dans Système, Listes de choix.

```php
'exemple.types' => ['libelle' => 'Types d\'exemple', 'options' => ['Simple', 'Double'], 'fixes' => ['Simple']],
```

- `fixes` : options dont le code se sert, qu'on ne peut pas masquer.
- Formulaire : `Listes::valeurs('exemple.types')`. Contrôle : `Listes::regle('exemple.types', $fiche?->type)`. Filtres et rapports : `Listes::toutes(...)`.
- Un statut qui fait avancer un dossier n'est pas une liste de choix : il reste dans le code.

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
| `statistiques` | Ajouter un rapport médical et ses graphiques au tableau de bord : une classe qui étend `App\Modules\Statistiques` |
| `acces.tracer` | Noter un accès hors d'une page du dossier |
| `sauvegarde.dossiers` | Copier un dossier de fichiers hors du serveur |
| `licence.patients`, `licence.consultations` | Compter l'usage pour la licence |
| `ordonnance.verrou`, `facture.verrou`, `releve.verrou` | Empêcher la modification d'une pièce |
| `facturation.declencheurs` | Proposer les actes qu'un tarif peut facturer seul |
| `acte.realise`, `acte.annule`, `compte.provisoire` | Tenir le compte du patient |
| `patient.arrive`, `visite.ouverte` | Relier l'accueil, la file d'attente et l'agenda |
| `patient.rattache`, `service.patients` | Dire quels patients suit un service |
| `patient.champs`, `patient.documents`, `patient.resume`, `patient.consentement` | Compléter le dossier du patient |
| `personne.occupee`, `salle.occupee` | Refuser un créneau déjà pris : garde, congé, bloc, rendez-vous |
| `couverture.refusee` | Écarter un payeur dont les droits sont refusés |
| `etiquettes`, `documents` | Proposer une étiquette ou un document aux imprimantes |

## Arrêter un module

```dotenv
MODULES_DESACTIVES=Maternite,Urgences
```

Puis `php artisan optimize`. Ses pages, son menu et ses chiffres disparaissent ; ses tables et ses données restent, et reviennent si le module est réactivé. Un module nécessaire à un autre, ou obligatoire, ne peut pas être arrêté seul : le logiciel l'indique au démarrage.

© 2026 Mecxer Inc.
