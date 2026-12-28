<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires\Services;

use Modules\Formulaires\Models\Formulaire;

/** Fiches fournies avec le logiciel. Chaque hôpital reçoit sa copie et l'adapte. */
class ModelesStandard
{
    /** Crée les fiches qui manquent à cet hôpital, sans toucher à celles qu'il a modifiées. */
    public function installer(int $hopital): void
    {
        $presentes = Formulaire::where('proprietaite_id', $hopital)->whereNotNull('cle')->pluck('cle');
        foreach (array_diff_key($this->tous(), $presentes->flip()->all()) as $cle => $modele) {
            Formulaire::createOrFirst(['proprietaite_id' => $hopital, 'cle' => $cle], $modele);
        }
    }

    /** @return array<string, array{titre: string, description: string, clinique: bool, champs: array}> */
    public function tous(): array
    {
        return [
            Formulaire::DOSSIER => ['titre' => 'Champs ajoutés au dossier patient', 'description' => 'Ces champs apparaissent dans la création et la modification d\'un patient.', 'clinique' => false, 'champs' => $this->champs([
                'Profession', 'État civil' => ['Célibataire', 'Marié(e)', 'Divorcé(e)', 'Veuf ou veuve'], 'Langue parlée', 'Nationalité', 'Pièce d\'identité (type et numéro)',
            ])],
            'admission' => ['titre' => 'Fiche d\'admission', 'description' => 'À l\'accueil, à l\'entrée du patient.', 'clinique' => false, 'champs' => $this->champs([
                '# Entrée', 'Date d\'entrée|date|!', 'Mode d\'entrée' => ['Domicile', 'Urgences', 'Consultation', 'Transfert d\'un autre hôpital'], 'Adressé par', 'Motif d\'entrée|long|!',
                '# Accompagnant', 'Nom de l\'accompagnant', 'Lien avec le patient', 'Téléphone de l\'accompagnant',
                '# Formalités', 'Documents remis' => [['Pièce d\'identité', 'Carte d\'assurance', 'Lettre de référence', 'Carnet de santé']], 'Objets de valeur déposés|long', 'Règlement de l\'hôpital expliqué|ouinon',
            ])],
            'observation' => ['titre' => 'Observation médicale d\'entrée', 'description' => 'Examen du médecin à l\'arrivée en hospitalisation.', 'clinique' => true, 'champs' => $this->champs([
                '# Histoire', 'Motif de consultation|long|!', 'Histoire de la maladie|long|!', 'Antécédents médicaux|long', 'Antécédents chirurgicaux|long', 'Antécédents familiaux|long', 'Traitements en cours|long', 'Allergies vérifiées|ouinon|!',
                'Mode de vie' => [['Tabac', 'Alcool', 'Autres substances']],
                '# Examen', 'État général' => ['Bon', 'Altéré', 'Mauvais'], 'Conscience' => ['Normale', 'Confuse', 'Coma'], 'Appareil cardiovasculaire|long', 'Appareil respiratoire|long', 'Abdomen|long', 'Système nerveux|long', 'Peau et muqueuses|long', 'Autres constatations|long',
                '# Conclusion', 'Hypothèses de diagnostic|long|!', 'Examens demandés|long', 'Conduite à tenir|long|!',
            ])],
            'evaluation_infirmiere' => ['titre' => 'Évaluation infirmière d\'entrée', 'description' => 'Autonomie et risques, à l\'arrivée dans le service.', 'clinique' => true, 'champs' => $this->champs([
                '# Autonomie', 'Se laver' => ['Seul', 'Avec aide', 'Dépendant'], 'S\'habiller' => ['Seul', 'Avec aide', 'Dépendant'], 'Manger' => ['Seul', 'Avec aide', 'Dépendant'], 'Se déplacer' => ['Seul', 'Avec aide', 'Dépendant'], 'Continence' => ['Normale', 'Partielle', 'Aucune'],
                '# Risques', 'Risques repérés' => [['Chute', 'Escarre', 'Dénutrition', 'Fausse route', 'Fugue', 'Infection']], 'État de la peau|long', 'Dispositifs en place' => [['Voie veineuse', 'Sonde urinaire', 'Sonde gastrique', 'Drain', 'Oxygène']],
                '# Besoins', 'Douleur (0 à 10)|nombre', 'Régime alimentaire', 'Sommeil', 'Besoins particuliers|long',
            ])],
            'consentement' => ['titre' => 'Consentement éclairé', 'description' => 'Avant une opération, une anesthésie ou un examen à risque.', 'clinique' => true, 'champs' => $this->champs([
                'Acte proposé|long|!', 'Bénéfices expliqués|long|!', 'Risques expliqués|long|!', 'Autres possibilités expliquées|long', 'Langue de l\'explication', 'Interprète présent', 'Décision' => ['Accepte', 'Refuse', '!'],
                'Nom du signataire|texte|!', 'Qualité du signataire' => ['Patient', 'Parent', 'Tuteur', 'Conjoint', 'Autre'], 'Témoin', 'Document papier signé et classé|ouinon|!',
            ])],
            'anesthesie' => ['titre' => 'Consultation avant anesthésie', 'description' => 'Évaluation avant le bloc opératoire.', 'clinique' => true, 'champs' => $this->champs([
                'Intervention prévue|texte|!', 'Date prévue|date', '# Antécédents', 'Anesthésies précédentes et incidents|long', 'Maladies associées' => [['Hypertension', 'Diabète', 'Asthme', 'Drépanocytose', 'Cardiopathie', 'Insuffisance rénale', 'Épilepsie']], 'Traitements en cours|long',
                '# Examen', 'Score ASA' => ['1', '2', '3', '4', '5', '!'], 'Mallampati' => ['1', '2', '3', '4'], 'Ouverture de bouche (mm)|nombre', 'État dentaire', 'Auscultation|long',
                '# Décision', 'Type d\'anesthésie prévu' => ['Générale', 'Rachianesthésie', 'Péridurale', 'Locorégionale', 'Locale'], 'Consignes de jeûne|long|!', 'Prémédication|long', 'Sang réservé|ouinon', 'Apte à l\'anesthésie|ouinon|!',
            ])],
            'sortie' => ['titre' => 'Compte rendu de sortie', 'description' => 'Résumé remis au patient et à son médecin.', 'clinique' => true, 'champs' => $this->champs([
                'Date d\'entrée|date|!', 'Date de sortie|date|!', 'Motif d\'hospitalisation|long|!', 'Diagnostic de sortie|long|!', 'Évolution pendant le séjour|long', 'Examens importants|long', 'Traitement de sortie|long|!',
                'Mode de sortie' => ['Guéri', 'Amélioré', 'Contre avis médical', 'Transféré', 'Décédé', '!'], 'Consignes au patient|long|!', 'Signes qui doivent faire revenir|long', 'Prochain rendez-vous|date',
            ])],
            'pediatrie' => ['titre' => 'Fiche pédiatrique', 'description' => 'Pour les enfants de moins de 15 ans.', 'clinique' => true, 'champs' => $this->champs([
                '# Naissance', 'Terme (semaines)|nombre', 'Poids de naissance (g)|nombre', 'Mode d\'accouchement' => ['Voie basse', 'Césarienne'], 'Problèmes à la naissance|long',
                '# Croissance', 'Poids (kg)|nombre|!', 'Taille (cm)|nombre', 'Périmètre crânien (cm)|nombre', 'Périmètre brachial (mm)|nombre', 'Œdèmes|ouinon',
                '# Suivi', 'Alimentation' => ['Allaitement exclusif', 'Mixte', 'Lait artificiel', 'Diversifiée'], 'Vaccins à jour|ouinon', 'Vaccins manquants', 'Développement|long', 'Conclusion|long|!',
            ])],
        ];
    }

    /**
     * Écriture courte : « Libellé|type|! » (! = obligatoire), « # Partie », 'Libellé' => ['a', 'b'] pour un choix
     * et 'Libellé' => [['a', 'b']] pour plusieurs. Un « ! » dans les choix rend la réponse obligatoire.
     */
    private function champs(array $lignes): array
    {
        $champs = [];
        foreach ($lignes as $cle => $valeur) {
            if (is_string($cle)) {
                $multiple = is_array($valeur[0]);
                $options = $multiple ? $valeur[0] : $valeur;
                $champs[] = ['libelle' => $cle, 'type' => $multiple ? 'multiple' : 'choix', 'options' => array_values(array_diff($options, ['!'])), 'requis' => in_array('!', $options, true)];
            } elseif (str_starts_with($valeur, '# ')) {
                $champs[] = ['libelle' => substr($valeur, 2), 'type' => 'section'];
            } else {
                $parties = explode('|', $valeur);
                $champs[] = ['libelle' => $parties[0], 'type' => $parties[1] ?? 'texte', 'requis' => isset($parties[2])];
            }
        }

        return \App\Support\ChampsLibres::normaliser($champs);
    }
}
