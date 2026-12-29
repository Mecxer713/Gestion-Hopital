<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import Rejets from '@modules/Assurances/Components/Rejets.vue';
import { date, montant } from '@/format';

defineProps({ releves: Array, totaux: [Object, Array], a_relever: Array, rejets: Array, accords: Array, connexions: Array });
const form = useForm({ url: '', jeton: '', actif: true });
const payeur = ref(null);
const regler = (p) => { payeur.value = p; form.clearErrors(); Object.assign(form, { url: p.connexion?.url || '', jeton: '', actif: p.connexion?.actif ?? true }); };
</script>

<template>
    <PageModule titre="Assurances et tiers payant" sous-titre="Ce que les payeurs doivent encore, ce qu'ils refusent et les accords en attente.">
        <Carte titre="Relevés en attente de remboursement">
            <p v-if="releves.length" class="mb-4 text-sm text-secondary-700">Total attendu : <strong v-for="(total, devise) in totaux" :key="devise" class="mr-3">{{ montant(total, devise) }}</strong></p>
            <TableauSimple :colonnes="[{ key: 'num_releve', label: 'Relevé' }, { key: 'payeur', label: 'Payeur' }, { key: 'periode', label: 'Mois' }, { key: 'montant', label: 'Montant', droite: true }, { key: 'jours', label: 'Attente', droite: true }, { key: 'envoi', label: 'Transmission' }, { key: 'actions', label: '', droite: true }]" :lignes="releves" vide="Aucun relevé en attente.">
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('assurances.releve', ligne.id)" /></template>
                <template #num_releve="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('assurances.releve', ligne.id)">{{ ligne.num_releve }}</Link></template>
                <template #montant="{ ligne }">{{ montant(ligne.montant, ligne.devise) }}</template>
                <template #jours="{ ligne }"><span :class="ligne.jours > 60 ? 'font-semibold text-danger-700' : ''">{{ ligne.jours }} j</span></template>
                <template #envoi="{ ligne }">{{ ligne.envoi ? `${ligne.envoi.statut} le ${date(ligne.envoi.created_at)}` : 'Pas encore transmis' }}</template>
            </TableauSimple>
        </Carte>
        <Carte v-if="a_relever.length" titre="Parts pas encore relevées" aide="Créez le relevé du mois depuis la page du payeur.">
            <TableauSimple :colonnes="[{ key: 'payeur', label: 'Payeur' }, { key: 'montant', label: 'Montant', droite: true }]" :lignes="a_relever.map((l) => ({ ...l, cle: `${l.id}${l.devise}` }))">
                <template #payeur="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('entreprises.show', ligne.id)">{{ ligne.payeur }}</Link></template>
                <template #montant="{ ligne }">{{ montant(ligne.montant, ligne.devise) }}</template>
            </TableauSimple>
        </Carte>
        <Carte titre="Rejets à traiter"><Rejets :rejets="rejets" /></Carte>
        <Carte titre="Accords en attente de réponse">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Demandé' }, { key: 'patient', label: 'Patient' }, { key: 'payeur', label: 'Payeur' }, { key: 'objet', label: 'Objet' }]" :lignes="accords" vide="Aucun accord en attente.">
                <template #created_at="{ ligne }">{{ date(ligne.created_at) }}</template>
                <template #patient="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('assurances.patient', ligne.patient_id)">{{ ligne.patient?.nom_pat }}</Link></template>
                <template #payeur="{ ligne }">{{ ligne.entreprise?.nom_entrep }}</template>
            </TableauSimple>
        </Carte>
        <Carte v-if="connexions.length" titre="Connexion directe aux payeurs" aide="Facultatif. Si un payeur vous donne une adresse d'envoi, le relevé lui parvient sans fichier. Aucune donnée médicale n'est envoyée.">
            <TableauSimple :colonnes="[{ key: 'nom', label: 'Payeur' }, { key: 'connexion', label: 'Adresse' }, { key: 'actions', label: '', droite: true }]" :lignes="connexions">
                <template #connexion="{ ligne }">{{ ligne.connexion ? `${ligne.connexion.url}${ligne.connexion.actif ? '' : ' (arrêtée)'}` : 'Par fichier' }}</template>
                <template #actions="{ ligne }"><BoutonLigne action="modifier" titre="Régler la connexion" @click="regler(ligne)" /></template>
            </TableauSimple>
            <form v-if="payeur" class="mt-5 grid items-start gap-4 rounded-xl bg-secondary-50 p-4 sm:grid-cols-4" @submit.prevent="form.put(route('assurances.connecter', payeur.id), { preserveScroll: true, onSuccess: () => (payeur = null) })">
                <Champ id="url" v-model="form.url" class="sm:col-span-2" type="url" :label="`Adresse de ${payeur.nom}`" placeholder="https://" required :error="form.errors.url" />
                <Champ id="jeton" v-model="form.jeton" type="password" autocomplete="off" label="Jeton d'accès" aide="Vide : garder l'actuel." :error="form.errors.jeton" />
                <Champ id="actif" v-model="form.actif" type="select" label="Envoi direct" :options="[{ value: true, label: 'Activé' }, { value: false, label: 'Arrêté' }]" />
                <div class="flex justify-end gap-3 sm:col-span-4"><Bouton variante="neutre" @click="payeur = null">Annuler</Bouton><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
