<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, dateHeure, montant } from '@/format';

const props = defineProps({ transfert: Object, recu: Boolean, medecin: Boolean, ressemblants: Array });
const identite = props.transfert.dossier.identite;
const reponse = useForm({ patient_id: '', reponse: '' });
const annuler = () => {
    if (confirm('Annuler cet envoi ? L\'autre hôpital ne verra plus le dossier.')) router.post(route('transferts.annuler', props.transfert.id));
};
const texte = (colonne, valeur) => {
    if (valeur === null || valeur === undefined || valeur === '') return colonne.vide || '';
    if (colonne.type === 'date') return date(valeur);
    if (colonne.type === 'dateHeure') return dateHeure(valeur);
    if (colonne.type === 'montant') return montant(valeur);
    if (Array.isArray(valeur)) return valeur.map((v) => (typeof v === 'object' ? Object.values(v).filter((x) => typeof x !== 'boolean').join(' ') : v)).join(', ');
    return valeur;
};
</script>

<template>
    <PageModule :titre="`Transfert de ${identite.nom_pat}`" :sous-titre="`${transfert.statut}, envoyé le ${dateHeure(transfert.created_at)} par ${transfert.medecin}`" :retour="route('transferts.index', { sens: recu ? 'recus' : 'envoyes' })" largeur="max-w-5xl">
        <template #actions>
            <Bouton v-if="!recu && medecin && transfert.statut === 'Envoyé'" variante="danger" @click="annuler">Annuler l'envoi</Bouton>
            <Bouton v-if="recu && transfert.patient_destination_id" :href="route('patients.show', transfert.patient_destination_id)">Dossier du patient</Bouton>
            <Bouton v-if="!recu" variante="neutre" :href="route('patients.show', transfert.patient_id)">Dossier du patient</Bouton>
        </template>
        <Carte titre="Demande">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-secondary-500">De</dt><dd>{{ transfert.proprietaite.nom_firme }} {{ transfert.proprietaite.telephone }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Vers</dt><dd>{{ transfert.destination.nom_firme }} {{ transfert.destination.telephone }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Service, priorité</dt><dd :class="{ 'font-semibold text-danger-700': transfert.urgent }">{{ transfert.service || 'Non précisé' }}, {{ transfert.urgent ? 'urgent' : 'normal' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-secondary-500">Motif</dt><dd class="whitespace-pre-line">{{ transfert.motif }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Base de l'envoi</dt><dd>{{ transfert.base_accord }}</dd></div>
                <div v-if="transfert.reponse" class="sm:col-span-3"><dt class="text-xs text-secondary-500">Réponse</dt><dd class="whitespace-pre-line">{{ transfert.reponse }}</dd></div>
            </dl>
        </Carte>
        <Carte v-if="recu && medecin && transfert.statut === 'Envoyé'" titre="Votre réponse">
            <form class="space-y-5" @submit.prevent="reponse.post(route('transferts.accepter', transfert.id))">
                <Champ id="dossier" v-model="reponse.patient_id" type="select" label="Dossier du patient chez vous" :options="[{ value: '', label: 'Ouvrir un nouveau dossier' }, ...ressemblants.map((p) => ({ value: p.id, label: [p.nom_pat, p.num_dossier, date(p.date_naissance), p.tel_pat].filter(Boolean).join(' · ') }))]" :aide="ressemblants.length ? 'Des dossiers ressemblent à cette personne : vérifiez avant d\'en ouvrir un autre.' : 'Aucun dossier ressemblant.'" :error="reponse.errors.patient_id" />
                <Champ id="reponse" v-model="reponse.reponse" type="textarea" label="Message à l'hôpital d'origine" aide="Obligatoire pour un refus." :error="reponse.errors.reponse" />
                <InputError :message="reponse.errors.transfert" />
                <div class="flex justify-end gap-3"><Bouton variante="danger" :disabled="reponse.processing" @click="reponse.post(route('transferts.refuser', transfert.id))">Refuser</Bouton><Bouton type="submit" :disabled="reponse.processing">Accepter le patient</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Patient" :aide="`Copie figée le ${dateHeure(transfert.created_at)}.`">
            <p v-if="identite.allergies" class="mb-4 rounded-xl bg-danger-50 p-3 text-sm font-semibold text-danger-800">Allergies : {{ identite.allergies }}</p>
            <dl class="grid gap-4 text-sm sm:grid-cols-4">
                <div><dt class="text-xs text-secondary-500">Naissance</dt><dd>{{ identite.date_naissance_estimee ? `Environ ${identite.age_pat} ans` : date(identite.date_naissance) }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Sexe</dt><dd>{{ identite.sexe }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Téléphone</dt><dd>{{ identite.tel_pat }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Groupe sanguin</dt><dd>{{ identite.groupe_sanguin || 'Inconnu' }}</dd></div>
                <div class="sm:col-span-4"><dt class="text-xs text-secondary-500">Antécédents</dt><dd class="whitespace-pre-line">{{ identite.antecedents || 'Aucun noté' }}</dd></div>
            </dl>
        </Carte>
        <Carte v-for="r in transfert.dossier.rubriques" :key="r.titre" :titre="r.titre">
            <TableauSimple :colonnes="r.colonnes" :lignes="r.lignes"><template v-for="c in r.colonnes" :key="c.key" #[c.key]="{ ligne }">{{ texte(c, ligne[c.key]) }}</template></TableauSimple>
        </Carte>
    </PageModule>
</template>
