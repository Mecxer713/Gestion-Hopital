<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, teinte } from '@/format';

const props = defineProps({ diagnostics: Object, filters: Object });
const roles = computed(() => usePage().props.auth.user?.roles || []);
const medecin = computed(() => roles.value.includes('Médecin'));
const admin = computed(() => roles.value.some((r) => ['SuperAdmin', 'Admin'].includes(r)));
const search = ref(props.filters.search || '');
const retirer = (d) => {
    if (confirm(`Retirer « ${d.code.libelle} » du dossier de ${d.patient?.nom_pat} ?`)) router.delete(route('diagnostics.destroy', d.id), { preserveScroll: true });
};
const colonnes = [{ key: 'date', label: 'Date' }, { key: 'patient', label: 'Patient' }, { key: 'code', label: 'Diagnostic' }, { key: 'certitude', label: 'Certitude' }, { key: 'auteur', label: 'Médecin' }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Diagnostics" sous-titre="Codés d'après la CIM-10 de l'OMS.">
        <template #actions>
            <Bouton v-if="admin" variante="neutre" :href="route('diagnostics.catalogue')">Catalogue des codes</Bouton>
            <Bouton variante="neutre" :href="route('diagnostics.rapport')">Rapport sanitaire</Bouton>
            <Bouton v-if="medecin" :href="route('diagnostics.create')">Nouveau diagnostic</Bouton>
        </template>
        <Carte>
            <form class="mb-5 flex items-end gap-4" @submit.prevent="router.get(route('diagnostics.index'), search ? { search } : {}, { preserveState: true })">
                <Champ id="search" v-model="search" class="grow" label="Patient, code ou maladie" /><Bouton type="submit">Chercher</Bouton>
            </form>
            <TableauSimple :colonnes="colonnes" :lignes="diagnostics.data" vide="Aucun diagnostic.">
                <template #date="{ ligne }">{{ date(ligne.date) }}</template>
                <template #patient="{ ligne }"><Link v-if="ligne.patient" class="text-primary-600 hover:underline" :href="route('patients.show', ligne.patient.id)">{{ ligne.patient.nom_pat }}</Link></template>
                <template #code="{ ligne }"><strong>{{ ligne.code.code }}</strong> {{ ligne.code.libelle }} <span v-if="ligne.code.a_declarer" class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">À déclarer</span></template>
                <template #certitude="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.certitude)">{{ ligne.certitude }}</span></template>
                <template #auteur="{ ligne }">{{ ligne.auteur?.name }}</template>
                <template #actions="{ ligne }"><span v-if="medecin" class="whitespace-nowrap"><button v-if="ligne.certitude === 'Suspecté'" type="button" class="mr-3 text-primary-600 hover:underline" @click="router.patch(route('diagnostics.confirmer', ligne.id), {}, { preserveScroll: true })">Confirmer</button><button type="button" class="text-danger-600 hover:underline" @click="retirer(ligne)">Retirer</button></span></template>
            </TableauSimple>
            <Pagination :page="diagnostics" />
        </Carte>
    </PageModule>
</template>
