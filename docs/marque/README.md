# FAVORIX HEALTH : règles de marque

FAVOR SERVICE (maison mère) → FAVORIX (marque ombrelle) → **FAVORIX HEALTH** (produit, ancien nom MEDICARE PRO). Les modules gardent des noms simples : ce ne sont pas des marques.

Signature : SMART HEALTHCARE. BETTER MANAGEMENT.

## Logo

Les fichiers sont dans `public/images/marque/`. Dans les pages, utilisez le composant `ApplicationLogo` avec `variante`.

| Fichier | Emploi |
| --- | --- |
| `logo.svg` | Logo complet sur fond clair |
| `logo-inverse.svg` | Logo complet sur fond sombre ou photo |
| `logo-monochrome.svg`, `logo-monochrome-blanc.svg` | Impression en une couleur, tampon, gravure |
| `symbole.svg` | Croix seule : favicon, petits espaces |
| `wordmark.svg`, `wordmark-inverse.svg` | Nom seul, à côté du symbole ou sans lui |
| `icone-180.png`, `icone-192.png`, `icone-512.png`, `icone-masquable-512.png` | Icône sur l'écran d'accueil d'un téléphone |

Ne changez ni les couleurs, ni les proportions du logo. Laissez autour un espace d'au moins un quart de sa hauteur. Le logo a ses propres bleus, un peu différents de la palette de l'interface.

Les factures, ordonnances et étiquettes portent le logo de l'hôpital, pas celui de FAVORIX HEALTH.

## Couleurs

| Nom | Valeur | Classe Tailwind |
| --- | --- | --- |
| Midnight Navy | `#101827` | `secondary-900` |
| Medical Blue | `#168ACB` | `primary-500` |
| Health Teal | `#24B8B0` | `accent-500` |
| Clinical White | `#F3F6FA` | `secondary-50` |

Les boutons utilisent `primary-600` (`#0F74AD`) : le texte blanc y est plus lisible que sur `#168ACB`. Vert, orange et rouge sont réservés aux états (payé, en attente, annulé) et aux niveaux d'urgence.

## Typographies

Montserrat pour les titres (`font-heading`, appliquée à `h1`, `h2` et `h3`), Inter pour l'interface (`font-sans`). Elles sont servies par le logiciel et marchent sans Internet.

## Menu

| Partie du menu | Modules |
| --- | --- |
| Gestion des patients | Admissions, Patients, Urgences et file, Rendez-vous, Transferts |
| Dossier médical | Consultations, Fiches médicales, Ordonnances, Diagnostics, Laboratoire, Imagerie, Maternité |
| Hospitalisation | Chambres, Hospitalisations, Soins infirmiers, Bloc opératoire |
| Pharmacie | Délivrance, Médicaments et stock, Fournisseurs, Commandes, Réceptions |
| Facturation | Actes à facturer, Facturation, Caisse, Tarifs, Payeurs, Assurances |
| Rapports | Rapports, Rapport sanitaire, Rapports médicaux, Tableau du groupe |
| Administration | Personnel, planning, congés, contrats, matériel, fiches patient, impression |
| Système | Paramètres, listes de choix, licences, rôles et droits, journaux |

## Noms techniques conservés

La base, le compte PostgreSQL, l'image et le projet Docker de `deploiement/local` s'appellent toujours `medicarepro`. Les renommer créerait une base vide à la place de celle de l'hôpital.
