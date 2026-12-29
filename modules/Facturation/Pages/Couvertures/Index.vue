<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { peut } from '@/droits';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date } from '@/format';

const props = defineProps({ patient: Object, couvertures: Array, payeurs: Array, appliques: Array });
const vide = () => ({ entreprise_id: props.payeurs[0]?.id ?? null, num_affilie: '', taux: '', ordre: props.couvertures.length + 1, debut: '', fin: '' });
const enCours = ref(null);
const form = useForm(vide());
const modifier = (c) => {
    enCours.value = c;
    form.clearErrors();
    Object.assign(form, { entreprise_id: c.entreprise_id, num_affilie: c.num_affilie || '', taux: c.taux ?? '', ordre: c.ordre, debut: c.debut || '', fin: c.fin || '' });
};
const fermer = () => {
    enCours.value = null;
    form.clearErrors();
    Object.assign(form, vide());
};
const envoyer = () => {
    const options = { preserveScroll: true, onSuccess: fermer };
    enCours.value ? form.put(route('couvertures.update', enCours.value.id), options) : form.post(route('couvertures.store', props.patient.id), options);
};
const supprimer = (c) => {
    if (confirm(`Retirer la couverture ${c.entreprise.nom_entrep} ? Les factures déjà établies ne changent pas.`)) router.delete(route('couvertures.destroy', c.id), { preserveScroll: true });
};
</script>

<template>
    <PageModule :titre="`Couvertures de ${patient.nom_pat}`" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-5xl">
        <Carte titre="Appliqué à la prochaine facture">
            <p v-if="!appliques.length" class="text-sm text-secondary-500">Le patient paie la totalité.</p>
            <ol v-else class="list-inside list-decimal space-y-1 text-sm text-secondary-800"><li v-for="p in appliques" :key="p.entreprise_id">{{ p.nom }} : {{ p.taux }} %</li></ol>
        </Carte>
        <Carte titre="Couvertures enregistrées">
            <TableauSimple :colonnes="[{ key: 'ordre', label: 'Ordre' }, { key: 'payeur', label: 'Payeur' }, { key: 'num_affilie', label: 'N° d\'affilié' }, { key: 'taux', label: 'Taux', droite: true }, { key: 'validite', label: 'Validité' }, { key: 'actions', label: '', droite: true }]" :lignes="couvertures" vide="Aucune couverture enregistrée.">
                <template #payeur="{ ligne }">{{ ligne.entreprise?.nom_entrep }}<span class="block text-xs text-secondary-500">{{ ligne.entreprise?.type }}</span></template>
                <template #taux="{ ligne }">{{ ligne.taux === null ? 'Convention' : `${ligne.taux} %` }}</template>
                <template #validite="{ ligne }">{{ ligne.debut ? `du ${date(ligne.debut)}` : '' }} {{ ligne.fin ? `jusqu'au ${date(ligne.fin)}` : 'sans limite' }}</template>
                <template #actions="{ ligne }">
                    <BoutonLigne v-if="peut('COUVERTURES:UPDATE')" action="modifier" @click="modifier(ligne)" />
                    <BoutonLigne v-if="peut('COUVERTURES:DELETE')" action="supprimer" titre="Retirer" @click="supprimer(ligne)" />
                </template>
            </TableauSimple>
        </Carte>
        <Carte :titre="enCours ? 'Modifier la couverture' : 'Ajouter une couverture'">
            <p v-if="!payeurs.length" class="text-sm text-secondary-500">Un comptable doit d'abord enregistrer un payeur dans la page Payeurs.</p>
            <form v-else class="grid items-start gap-4 sm:grid-cols-3" @submit.prevent="envoyer">
                <Champ id="entreprise_id" v-model="form.entreprise_id" type="select" label="Payeur" :options="payeurs.map((p) => ({ value: p.id, label: `${p.nom_entrep} (${p.type})` }))" :error="form.errors.entreprise_id" />
                <Champ id="num_affilie" v-model="form.num_affilie" label="N° d'affilié" :error="form.errors.num_affilie" />
                <Champ id="taux" v-model="form.taux" type="number" min="0" max="100" step="0.01" label="Taux (%)" aide="Vide : le taux de la convention." :error="form.errors.taux" />
                <Champ id="ordre" v-model="form.ordre" type="number" min="1" max="9" label="Ordre" aide="1 paie en premier." required :error="form.errors.ordre" />
                <Champ id="debut" v-model="form.debut" type="date" label="Début" :error="form.errors.debut" />
                <Champ id="fin" v-model="form.fin" type="date" label="Fin" :error="form.errors.fin" />
                <div class="flex justify-end gap-2 sm:col-span-3">
                    <Bouton v-if="enCours" variante="neutre" @click="fermer">Annuler</Bouton>
                    <Bouton type="submit" :disabled="form.processing">{{ enCours ? 'Enregistrer' : 'Ajouter' }}</Bouton>
                </div>
            </form>
        </Carte>
    </PageModule>
</template>
