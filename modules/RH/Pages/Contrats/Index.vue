<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { date } from '@/format';

const props = defineProps({ contrats: Object, a_renouveler: Array, sans_contrat: Number, agents: Array, types: Array });
const vide = { agent_id: null, type: props.types[0], fonction: '', debut: '', fin: '', jours_conge: 30, note: '' };
const form = useForm({ ...vide });
const enCours = ref(null);
const modifier = (c) => { enCours.value = c?.id ?? null; Object.assign(form, c ? Object.fromEntries(Object.keys(vide).map((k) => [k, c[k] ?? ''])) : vide); form.clearErrors(); };
const enregistrer = () => {
    const options = { preserveScroll: true, onSuccess: () => modifier(null) };
    enCours.value ? form.put(route('contrats.update', enCours.value), options) : form.post(route('contrats.store'), options);
};
const supprimer = (c) => confirm(`Supprimer le contrat de ${c.agent?.noms} ?`) && router.delete(route('contrats.destroy', c.id), { preserveScroll: true });
</script>

<template>
    <PageModule titre="Contrats du personnel" sous-titre="Les jours de congé du contrat servent à calculer le solde de chacun.">
        <p v-if="a_renouveler.length" class="rounded-2xl border border-warning-200 bg-warning-50 p-4 text-sm text-warning-900">Contrats qui finissent dans 60 jours : <template v-for="(c, i) in a_renouveler" :key="c.id">{{ i ? ', ' : '' }}{{ c.agent }} ({{ date(c.fin) }})</template>.</p>
        <p v-if="sans_contrat" class="text-sm text-secondary-600">{{ sans_contrat }} agent(s) sans contrat en cours.</p>
        <Carte v-if="peutRoute(enCours ? 'contrats.update' : 'contrats.store')" :titre="enCours ? 'Modifier le contrat' : 'Nouveau contrat'">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="enregistrer">
                <Champ id="agent_id" v-model="form.agent_id" type="select" label="Agent" required :options="[{ value: null, label: 'Choisir' }, ...agents]" :error="form.errors.agent_id" />
                <Champ id="type" v-model="form.type" type="select" label="Contrat" :options="types" :error="form.errors.type" />
                <Champ id="fonction" v-model="form.fonction" class="sm:col-span-2" label="Fonction" required :error="form.errors.fonction" />
                <Champ id="debut" v-model="form.debut" type="date" label="Début" required :error="form.errors.debut" />
                <Champ id="fin" v-model="form.fin" type="date" label="Fin (vide si aucune)" :error="form.errors.fin" />
                <Champ id="jours_conge" v-model="form.jours_conge" type="number" min="0" max="365" label="Jours de congé par an" required :error="form.errors.jours_conge" />
                <Champ id="note" v-model="form.note" label="Note" :error="form.errors.note" />
                <div class="flex justify-end gap-3 sm:col-span-4"><Bouton v-if="enCours" variante="neutre" @click="modifier(null)">Annuler</Bouton><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte>
            <TableauSimple :colonnes="[{ key: 'agent', label: 'Agent' }, { key: 'type', label: 'Contrat' }, { key: 'fonction', label: 'Fonction' }, { key: 'debut', label: 'Période' }, { key: 'jours_conge', label: 'Congés par an', droite: true }, { key: 'actions', label: '', droite: true }]" :lignes="contrats.data" vide="Aucun contrat.">
                <template #agent="{ ligne }">{{ ligne.agent?.noms }}</template>
                <template #debut="{ ligne }">{{ date(ligne.debut) }}<template v-if="ligne.fin"> au {{ date(ligne.fin) }}</template></template>
                <template #actions="{ ligne }"><span class="inline-flex gap-2"><Bouton v-if="peutRoute('contrats.update')" variante="neutre" @click="modifier(ligne)">Modifier</Bouton><Bouton v-if="peutRoute('contrats.destroy')" variante="neutre" @click="supprimer(ligne)">Supprimer</Bouton></span></template>
            </TableauSimple>
            <Pagination :page="contrats" />
        </Carte>
    </PageModule>
</template>
