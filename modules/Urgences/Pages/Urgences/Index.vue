<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';
import Niveau from '../../Components/Niveau.vue';

const props = defineProps({ file: String, files: Array, attente: Array, en_cours: Array, termines: Array, niveaux: Object, soignant: Boolean });
const form = useForm({ file: props.file, patient_id: null, identite_provisoire: '', motif: '' });
const inconnu = ref(false);
const cle = ref(0); // vide la recherche de patient après l'envoi
const arrivee = () => form.transform((d) => ({ ...d, file: props.file, ...(inconnu.value ? { patient_id: null } : { identite_provisoire: '' }) }))
    .post(route('urgences.store'), { preserveScroll: true, onSuccess: () => { form.reset(); inconnu.value = false; cle.value++; } });

const maintenant = ref(Date.now());
const minutes = (p) => Math.max(0, Math.floor((maintenant.value - new Date(p.arrive_le.replace(' ', 'T')).getTime()) / 60000));
const duree = (m) => (m < 60 ? `${m} min` : `${Math.floor(m / 60)} h ${String(m % 60).padStart(2, '0')}`);
const enRetard = (p) => p.niveau && minutes(p) > props.niveaux[p.niveau].minutes;
const appeler = (p) => {
    const salle = prompt(`Appeler le numéro ${p.numero}. Dans quelle salle ?`, p.salle || '');
    if (salle !== null) router.post(route('urgences.appeler', p.id), { salle }, { preserveScroll: true });
};
let minuterie;
onMounted(() => { minuterie = setInterval(() => { maintenant.value = Date.now(); router.reload({ only: ['attente', 'en_cours', 'termines'] }); }, 30000); });
onBeforeUnmount(() => clearInterval(minuterie));
const nom = (p) => p.patient?.nom_pat || `${p.identite_provisoire} (non identifié)`;
</script>

<template>
    <PageModule titre="Urgences et file d'attente" sous-titre="Les cas les plus graves d'abord, puis l'ordre d'arrivée.">
        <template #actions><Bouton externe target="_blank" variante="neutre" :href="route('urgences.ecran')">Écran de la salle d'attente</Bouton></template>
        <nav class="flex gap-2" aria-label="File"><Link v-for="f in files" :key="f" :href="route('urgences.index', { file: f })" class="rounded-xl px-4 py-2 text-sm font-semibold" :class="f === file ? 'bg-primary-600 text-white' : 'bg-white text-secondary-700 ring-1 ring-secondary-200'" :aria-current="f === file ? 'page' : undefined">{{ f }}</Link></nav>
        <Carte titre="Nouvelle arrivée">
            <form class="grid items-start gap-5 md:grid-cols-[1fr_1fr_auto]" @submit.prevent="arrivee">
                <div>
                    <Champ v-if="inconnu" id="identite" v-model="form.identite_provisoire" label="Description de la personne" placeholder="Homme, environ 40 ans, accident de moto" :error="form.errors.identite_provisoire" />
                    <PatientSelect v-else :key="cle" v-model="form.patient_id" :error="form.errors.patient_id" />
                    <label class="mt-2 flex items-center gap-2 text-sm text-secondary-600"><input v-model="inconnu" type="checkbox" class="rounded border-secondary-300 text-primary-600"> Patient non identifié</label>
                </div>
                <Champ id="motif" v-model="form.motif" label="Motif" required :error="form.errors.motif" />
                <Bouton type="submit" class="md:mt-8" :disabled="form.processing">Enregistrer l'arrivée</Bouton>
            </form>
        </Carte>
        <Carte :titre="`En attente (${attente.length})`">
            <TableauSimple :colonnes="[{ key: 'numero', label: 'Numéro' }, { key: 'niveau', label: 'Gravité' }, { key: 'patient', label: 'Patient' }, { key: 'motif', label: 'Motif' }, { key: 'attente', label: 'Attente', droite: true }, { key: 'actions', label: '', droite: true }]" :lignes="attente" vide="Personne n'attend.">
                <template #numero="{ ligne }"><Link class="font-bold text-primary-600 hover:underline" :href="route('urgences.show', ligne.id)">{{ ligne.numero }}</Link></template>
                <template #niveau="{ ligne }"><Niveau :niveau="ligne.niveau" :niveaux="niveaux" /></template>
                <template #patient="{ ligne }">{{ nom(ligne) }}</template>
                <template #attente="{ ligne }"><span :class="{ 'font-bold text-danger-700': enRetard(ligne) }">{{ duree(minutes(ligne)) }}<span v-if="enRetard(ligne)"> · délai dépassé</span></span></template>
                <template #actions="{ ligne }">
                    <span class="whitespace-nowrap">
                        <Link v-if="soignant" class="mr-3 text-primary-600 hover:underline" :href="route('urgences.show', ligne.id)">{{ ligne.niveau ? 'Revoir le tri' : 'Trier' }}</Link>
                        <button type="button" class="mr-3 text-primary-600 hover:underline" @click="appeler(ligne)">{{ ligne.appele_le ? 'Rappeler' : 'Appeler' }}</button>
                        <button v-if="soignant" type="button" class="font-semibold text-primary-700 hover:underline" @click="router.post(route('urgences.prendre', ligne.id))">Prendre en charge</button>
                    </span>
                </template>
            </TableauSimple>
        </Carte>
        <Carte :titre="`En cours (${en_cours.length})`">
            <TableauSimple :colonnes="[{ key: 'numero', label: 'Numéro' }, { key: 'niveau', label: 'Gravité' }, { key: 'patient', label: 'Patient' }, { key: 'motif', label: 'Motif' }, { key: 'salle', label: 'Salle' }, { key: 'soignant', label: 'Pris en charge par' }]" :lignes="en_cours" vide="Aucune prise en charge en cours.">
                <template #numero="{ ligne }"><Link class="font-bold text-primary-600 hover:underline" :href="route('urgences.show', ligne.id)">{{ ligne.numero }}</Link></template>
                <template #niveau="{ ligne }"><Niveau :niveau="ligne.niveau" :niveaux="niveaux" /></template>
                <template #patient="{ ligne }">{{ nom(ligne) }}</template>
                <template #soignant="{ ligne }">{{ ligne.soignant?.name }}</template>
            </TableauSimple>
        </Carte>
        <Carte titre="Sortis depuis 24 heures">
            <TableauSimple :colonnes="[{ key: 'numero', label: 'Numéro' }, { key: 'patient', label: 'Patient' }, { key: 'orientation', label: 'Orientation' }]" :lignes="termines" vide="Aucune sortie.">
                <template #numero="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('urgences.show', ligne.id)">{{ ligne.numero }}</Link></template>
                <template #patient="{ ligne }">{{ nom(ligne) }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
