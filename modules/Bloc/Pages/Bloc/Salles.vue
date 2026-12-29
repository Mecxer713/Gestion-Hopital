<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';

defineProps({ salles: Array, services: Array });
const vide = { nom: '', service_id: null, actif: true };
const form = useForm({ ...vide });
const enCours = ref(null);
const modifier = (s) => { enCours.value = s?.id ?? null; Object.assign(form, s ? { nom: s.nom, service_id: s.service_id, actif: s.actif } : vide); form.clearErrors(); };
const enregistrer = () => {
    const options = { preserveScroll: true, onSuccess: () => modifier(null) };
    enCours.value ? form.put(route('salles-bloc.update', enCours.value), options) : form.post(route('salles-bloc.store'), options);
};
</script>

<template>
    <PageModule titre="Salles d'opération" :retour="route('bloc.index')" largeur="max-w-4xl">
        <Carte v-if="peutRoute(enCours ? 'salles-bloc.update' : 'salles-bloc.store')" :titre="enCours ? 'Modifier la salle' : 'Nouvelle salle'">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="enregistrer">
                <Champ id="nom" v-model="form.nom" label="Nom" required :error="form.errors.nom" />
                <Champ id="service_id" v-model="form.service_id" type="select" label="Service" :options="[{ value: null, label: 'Aucun' }, ...services]" :error="form.errors.service_id" />
                <Champ id="actif" v-model="form.actif" type="select" label="État" :options="[{ value: true, label: 'Ouverte' }, { value: false, label: 'Fermée' }]" />
                <div class="mt-7 flex gap-3"><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton><Bouton v-if="enCours" variante="neutre" @click="modifier(null)">Annuler</Bouton></div>
            </form>
        </Carte>
        <Carte>
            <TableauSimple :colonnes="[{ key: 'nom', label: 'Salle' }, { key: 'service', label: 'Service' }, { key: 'actif', label: 'État' }, { key: 'actions', label: '', droite: true }]" :lignes="salles" vide="Aucune salle.">
                <template #service="{ ligne }">{{ ligne.service?.nom }}</template>
                <template #actif="{ ligne }">{{ ligne.actif ? 'Ouverte' : 'Fermée' }}</template>
                <template #actions="{ ligne }"><BoutonLigne v-if="peutRoute('salles-bloc.update')" action="modifier" @click="modifier(ligne)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
