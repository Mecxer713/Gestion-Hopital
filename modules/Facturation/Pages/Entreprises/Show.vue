<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { aujourdhui, date, montant, teinte } from '@/format';
import Formulaire from './Partials/Formulaire.vue';

const props = defineProps({ entreprise: Object, a_relever: Array, releves: Array, types: Array });
const e = props.entreprise;

const fiche = useForm({ nom_entrep: e.nom_entrep, type: e.type, telephone: e.telephone || '', email: e.email || '', adresse: e.adresse || '', taux_prise_en_charge: e.taux_prise_en_charge, actif: e.actif });
const generation = useForm({ mois: aujourdhui().slice(0, 7) });
const reglement = useForm({ date: aujourdhui(), reference: '' });
const aRegler = ref(null);

const regler = () => reglement.post(route('releves.regler', aRegler.value.id), { preserveScroll: true, onSuccess: () => { aRegler.value = null; reglement.reset(); } });
const supprimerReleve = (r) => {
    if (confirm(`Supprimer le relevé ${r.num_releve} ? Ses factures pourront être relevées à nouveau.`)) router.delete(route('releves.destroy', r.id), { preserveScroll: true });
};
const supprimer = () => {
    if (confirm(`Supprimer ${e.nom_entrep} ?`)) router.delete(route('entreprises.destroy', e.id));
};
</script>

<template>
    <PageModule :titre="entreprise.nom_entrep" sous-titre="Convention et relevés mensuels" :retour="route('entreprises.index')">
        <template #actions><Bouton variante="danger" @click="supprimer">Supprimer</Bouton></template>

        <Carte titre="Convention" aide="Un nouveau taux s'applique aux prochaines factures seulement.">
            <Formulaire :form="fiche" :types="types" bouton="Enregistrer" @envoyer="fiche.put(route('entreprises.update', entreprise.id), { preserveScroll: true })" />
        </Carte>

        <Carte :titre="`Factures à relever (${a_relever.length})`">
            <TableauSimple :colonnes="[{ key: 'date_facture', label: 'Date' }, { key: 'num_facture', label: 'Facture' }, { key: 'nom_patient', label: 'Patient' }, { key: 'num_affilie', label: 'N° d\'affilié' }, { key: 'montant', label: 'Part du payeur', droite: true }]" :lignes="a_relever" vide="Aucune facture en attente de relevé.">
                <template #date_facture="{ ligne }">{{ date(ligne.date_facture) }}</template>
                <template #num_facture="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('factures.show', ligne.id)">{{ ligne.num_facture }}</Link></template>
                <template #montant="{ ligne }">{{ montant(ligne.montant, ligne.devise) }}</template>
            </TableauSimple>
            <form v-if="a_relever.length" class="mt-4 flex flex-wrap items-start gap-3" @submit.prevent="generation.post(route('releves.store', entreprise.id), { preserveScroll: true })">
                <Champ id="mois" v-model="generation.mois" type="month" label="Relever jusqu'à la fin de" required :error="generation.errors.mois" />
                <Bouton class="mt-7" type="submit" :disabled="generation.processing">Créer le relevé</Bouton>
            </form>
        </Carte>

        <Carte titre="Relevés">
            <TableauSimple :colonnes="[{ key: 'num_releve', label: 'Relevé' }, { key: 'periode', label: 'Mois' }, { key: 'factures_count', label: 'Factures', droite: true }, { key: 'montant', label: 'Montant', droite: true }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }]" :lignes="releves" vide="Aucun relevé.">
                <template #num_releve="{ ligne }"><a class="text-primary-600 hover:underline" :href="route('releves.pdf', ligne.id)">{{ ligne.num_releve }} (PDF)</a></template>
                <template #periode="{ ligne }">{{ date(ligne.periode).slice(3) }}</template>
                <template #montant="{ ligne }">{{ montant(ligne.montant, ligne.devise) }}</template>
                <template #statut="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}{{ ligne.regle_le ? ` le ${date(ligne.regle_le)}` : '' }}</span></template>
                <template #actions="{ ligne }">
                    <BoutonLigne action="pdf" externe :href="route('releves.pdf', ligne.id)" />
                    <template v-if="ligne.statut === 'Émis'">
                        <BoutonLigne action="valider" titre="Marquer réglé" @click="aRegler = ligne" />
                        <BoutonLigne action="supprimer" @click="supprimerReleve(ligne)" />
                    </template>
                </template>
            </TableauSimple>
            <form v-if="aRegler" class="mt-4 grid items-start gap-3 rounded-xl bg-secondary-50 p-4 sm:grid-cols-4" @submit.prevent="regler">
                <p class="text-sm font-medium text-secondary-900 sm:pt-9">Règlement de {{ aRegler.num_releve }}</p>
                <Champ id="date_reglement" v-model="reglement.date" type="date" label="Reçu le" required :error="reglement.errors.date" />
                <Champ id="reference" v-model="reglement.reference" label="Référence du virement" :error="reglement.errors.reference" />
                <div class="flex gap-2 sm:pt-7"><Bouton type="submit" :disabled="reglement.processing">Confirmer</Bouton><Bouton variante="neutre" @click="aRegler = null">Annuler</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
