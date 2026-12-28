<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';

const props = defineProps({ services: Array, personnel: Array, types: Array });
const colonnes = [{ key: 'nom', label: 'Service' }, { key: 'type', label: 'Type' }, { key: 'responsable', label: 'Responsable' }, { key: 'personnel', label: 'Personnel' }, { key: 'actions', label: '', droite: true }];
const enCours = ref(null);
const form = useForm({ nom: '', type: 'Clinique', responsable_id: null, actif: true, personnel: [] });
const vider = () => { enCours.value = null; form.defaults({ nom: '', type: 'Clinique', responsable_id: null, actif: true, personnel: [] }); form.reset(); form.clearErrors(); };
const modifier = (s) => {
    enCours.value = s.id;
    Object.assign(form, { nom: s.nom, type: s.type, responsable_id: s.responsable_id, actif: s.actif, personnel: s.personnel.map((p) => p.id) });
    document.getElementById('service')?.scrollIntoView({ behavior: 'smooth' });
};
const enregistrer = () => (enCours.value ? form.put(route('services.update', enCours.value), { preserveScroll: true, onSuccess: vider }) : form.post(route('services.store'), { preserveScroll: true, onSuccess: vider }));
const retirer = (s) => confirm(`Supprimer le service ${s.nom} ? Son personnel n'y sera plus affecté.`) && router.delete(route('services.destroy', s.id), { preserveScroll: true });
</script>

<template>
    <PageModule titre="Services de l'hôpital" sous-titre="Une personne affectée à un service ne modifie que les dossiers des patients de ce service. Sans service, elle n'est pas limitée.">
        <Carte>
            <TableauSimple :colonnes="colonnes" :lignes="services" vide="Aucun service. Créez-en pour limiter l'accès aux dossiers et organiser les admissions.">
                <template #nom="{ ligne }"><span class="font-medium">{{ ligne.nom }}</span><span v-if="!ligne.actif" class="ml-2 text-xs text-secondary-500">Fermé</span></template>
                <template #responsable="{ ligne }">{{ ligne.responsable?.name }}</template>
                <template #personnel="{ ligne }">{{ ligne.personnel.map((p) => p.name).join(', ') || 'Personne' }}</template>
                <template #actions="{ ligne }">
                    <button v-if="peutRoute('services.update')" type="button" class="font-medium text-primary-600 hover:underline" @click="modifier(ligne)">Modifier</button>
                    <button v-if="peutRoute('services.destroy')" type="button" class="ml-4 font-medium text-danger-600 hover:underline" @click="retirer(ligne)">Supprimer</button>
                </template>
            </TableauSimple>
        </Carte>
        <Carte v-if="peutRoute(enCours ? 'services.update' : 'services.store')" id="service" :titre="enCours ? 'Modifier le service' : 'Nouveau service'">
            <form class="grid items-start gap-4 sm:grid-cols-3" @submit.prevent="enregistrer">
                <Champ id="nom" v-model="form.nom" label="Nom" required :error="form.errors.nom" />
                <Champ id="type" v-model="form.type" type="select" label="Type" :options="types" :error="form.errors.type" />
                <Champ id="responsable_id" v-model="form.responsable_id" type="select" label="Responsable" :options="[{ value: null, label: 'Aucun' }, ...personnel.map((p) => ({ value: p.id, label: p.name }))]" :error="form.errors.responsable_id" />
                <fieldset class="sm:col-span-3">
                    <legend class="text-sm font-medium text-secondary-900">Personnel affecté</legend>
                    <div class="mt-2 grid max-h-56 gap-2 overflow-y-auto rounded-xl border border-secondary-200 p-3 sm:grid-cols-3">
                        <label v-for="p in personnel" :key="p.id" class="flex items-center gap-2 text-sm text-secondary-800"><input v-model="form.personnel" type="checkbox" :value="p.id" class="rounded border-secondary-300">{{ p.name }}</label>
                    </div>
                </fieldset>
                <label class="flex items-center gap-2 text-sm text-secondary-700"><input v-model="form.actif" type="checkbox" class="rounded border-secondary-300"> Service ouvert</label>
                <div class="flex justify-end gap-3 sm:col-span-2"><Bouton v-if="enCours" variante="neutre" @click="vider">Annuler</Bouton><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
