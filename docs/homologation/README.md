# Dossier de candidature à l'homologation

Préparé pour l'homologation des systèmes d'information hospitaliers par l'ANICNS (arrêté 1250 du 11 mars 2025). L'appel de 2026 est clos depuis le 12 juillet : ce dossier sert au prochain. **Relisez les exigences du nouvel appel avant l'envoi**, elles peuvent changer.

| Exigence | État | Où le montrer |
| --- | --- | --- |
| Architecture documentée | Prêt | [architecture.md](architecture.md) |
| Sécurité, chiffrement, traces | Prêt, sauf l'audit externe | [securite.md](securite.md) |
| Continuité et reprise (PCA, PRA) | Plan écrit, à compléter par site | [continuite.md](continuite.md) |
| API REST, HL7 FHIR R4 | Lecture seule | [api.md](api.md) |
| Bac à sable et démonstration | Prêt | [demonstration.md](demonstration.md) |
| Données personnelles et droits du patient | Prêt | [donnees-personnelles.md](donnees-personnelles.md) |
| Identifiant national de santé | Champ prêt ; format officiel à confirmer | Dossier patient |
| DICOM | Dépôt et téléchargement des fichiers | Module Imagerie |
| Diagnostics CIM-10 et rapport du mois | Prêt ; canevas officiel du SNIS à obtenir | Module Diagnostics |

## À faire par Mecxer Inc. avant l'envoi

1. Réunir les pièces de la société : RCCM, identification nationale, numéro impôt, attestations, références d'hôpitaux.
2. Faire réaliser un test d'intrusion par un prestataire indépendant et joindre son rapport.
3. Demander le format de l'identifiant national, les profils FHIR nationaux et le canevas du SNIS.
4. Faire valider par des cliniciens le tri des urgences, la maternité, les seuils de laboratoire et la liste des maladies à déclarer.
5. Signer avec chaque hôpital un contrat qui fixe qui garde le mot de passe des sauvegardes.

## Limites à annoncer franchement

- Pas de visionneuse DICOM ni de liaison directe avec les appareils (PACS, Modality Worklist).
- L'API ne permet pas d'écrire, et n'a pas été validée contre un profil national.
- Pas de synchronisation entre deux serveurs : un hôpital a un seul serveur, avec une copie extérieure.
- La déclaration KongoFiscal et le paiement GoPay restent à essayer avec de vrais accès.
