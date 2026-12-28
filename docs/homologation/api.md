# API

HL7 FHIR R4 (4.0.1), JSON, lecture seule. Adresse : `https://votre-serveur/api/fhir`.

## Accès

Un administrateur crée l'accès dans Échanges de données : nom du logiciel, ressources permises, date de fin. Le jeton s'affiche une seule fois et se coupe à tout moment.

```bash
curl -H "Authorization: Bearer mcp_…" "https://votre-serveur/api/fhir/Patient?identifier=P-2026-00012"
```

Un jeton ne lit que son hôpital. Un patient qui refuse le partage n'apparaît jamais. Chaque lecture est notée dans le journal des accès. Limite : 120 appels par minute.

## Ressources

| Ressource | Contenu |
| --- | --- |
| `Patient` | Identité, identifiant national, numéro de dossier |
| `Encounter` | Consultations, passages aux urgences, séjours |
| `Condition` | Diagnostics CIM-10 |
| `Observation` | Résultats de laboratoire, avec unités et bornes |
| `DiagnosticReport` | Examens de laboratoire et d'imagerie |
| `MedicationRequest` | Médicaments prescrits |

`GET /metadata` décrit le serveur sans jeton. Les autres appels : `GET /{Ressource}` et `GET /{Ressource}/{id}`.

| Critère | Exemple |
| --- | --- |
| `identifier` (Patient) | `?identifier=CD123` |
| `patient` (autres) | `?patient=Patient/dossier-15` |
| `_lastUpdated` | `?_lastUpdated=ge2026-01-31` |
| `_count`, `_offset` | 20 par page, 100 au plus ; suivez le lien `next` |

Un critère inconnu est refusé, pour ne pas renvoyer trop de dossiers. Les erreurs sont des `OperationOutcome` : 400 critère, 401 jeton, 403 droit, 404 introuvable, 429 trop d'appels.

## Limites

Pas d'écriture, pas de profil national, codes de laboratoire en texte (pas encore LOINC).
