<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import { dateHeure } from '@/format';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';
import Niveau from '../../Components/Niveau.vue';

const props = defineProps({ passage: Object, allergies: String, niveaux: Object, constantes: Object, orientations: Array, soignant: Boolean });
const ouvert = computed(() => props.passage.statut !== 'Terminé');
const tri = useForm({ niveau: props.passage.niveau ?? '', constantes: Object.fromEntries(Object.keys(props.constantes).map((c) => [c, props.passage.constantes?.[c] ?? null])) });
const trier = () => tri.transform((d) => ({ ...d, constantes: Object.fromEntries(Object.entries(d.constantes).map(([c, v]) => [c, v === '' ? null : v])) })).put(route('urgences.trier', props.passage.id), { preserveScroll: true });
const sortie = useForm({ orientation: '', compte_rendu: '' });
const identite = useForm({ patient_id: null });
const mesures = computed(() => Object.entries(props.passage.constantes || {}).map(([c, v]) => [props.constantes[c]?.[0] ?? c, `${v} ${props.constantes[c]?.[1] ?? ''}`]));
</script>

<template>
    <PageModule :titre="`${passage.numero} · ${passage.patient?.nom_pat ?? passage.identite_provisoire}`" :sous-titre="`${passage.file}, ${passage.statut.toLowerCase()}`" :retour="route('urgences.index', { file: passage.file })" largeur="max-w-5xl">
        <template #actions><Bouton v-if="soignant && passage.statut === 'En attente'" @click="router.post(route('urgences.prendre', passage.id))">Prendre en charge</Bouton></template>
        <p v-if="allergies" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm font-semibold text-danger-800" role="alert">Allergies : {{ allergies }}</p>
        <Carte>
            <dl class="grid gap-4 text-sm sm:grid-cols-4">
                <div><dt class="text-xs text-secondary-500">Gravité</dt><dd class="mt-1"><Niveau :niveau="passage.niveau" :niveaux="niveaux" /></dd></div>
                <div><dt class="text-xs text-secondary-500">Arrivée</dt><dd>{{ dateHeure(passage.arrive_le) }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Prise en charge</dt><dd>{{ dateHeure(passage.pris_en_charge_le) || 'Pas encore' }} {{ passage.soignant?.name }}</dd></div>
                <div v-if="passage.patient"><dt class="text-xs text-secondary-500">Dossier</dt><dd><Link class="text-primary-600 hover:underline" :href="route('patients.show', passage.patient.id)">{{ passage.patient.num_dossier }}</Link></dd></div>
                <div class="sm:col-span-4"><dt class="text-xs text-secondary-500">Motif</dt><dd>{{ passage.motif }}</dd></div>
            </dl>
            <form v-if="!passage.patient" class="mt-5 flex items-end gap-4 border-t border-secondary-100 pt-5" @submit.prevent="identite.put(route('urgences.identifier', passage.id))">
                <PatientSelect v-model="identite.patient_id" class="grow" label="Rattacher à un dossier" :error="identite.errors.patient_id" /><Bouton type="submit" :disabled="!identite.patient_id || identite.processing">Rattacher</Bouton>
            </form>
        </Carte>
        <Carte v-if="soignant && ouvert" titre="Tri et constantes" aide="Le niveau est choisi par le soignant. Le logiciel ne le calcule pas.">
            <form class="space-y-5" @submit.prevent="trier">
                <Champ id="niveau" v-model="tri.niveau" type="select" label="Niveau de gravité" required :options="[{ value: '', label: 'Choisir' }, ...Object.entries(niveaux).map(([n, x]) => ({ value: Number(n), label: `${n} · ${x.nom} (${x.minutes ? `à voir en ${x.minutes} min` : 'tout de suite'})` }))]" :error="tri.errors.niveau" />
                <div class="grid items-start gap-5 sm:grid-cols-3">
                    <Champ v-for="([nom, unite, min, max], c) in constantes" :id="c" :key="c" v-model="tri.constantes[c]" type="number" step="any" :min="min" :max="max" :label="`${nom} (${unite})`" :error="tri.errors[`constantes.${c}`]" />
                </div>
                <div class="flex justify-end"><Bouton type="submit" :disabled="tri.processing">Enregistrer le tri</Bouton></div>
            </form>
        </Carte>
        <Carte v-else-if="mesures.length" titre="Constantes à l'arrivée"><dl class="grid gap-4 text-sm sm:grid-cols-4"><div v-for="[nom, v] in mesures" :key="nom"><dt class="text-xs text-secondary-500">{{ nom }}</dt><dd>{{ v }}</dd></div></dl></Carte>
        <Carte v-if="soignant && ouvert" titre="Sortie">
            <form class="space-y-5" @submit.prevent="sortie.post(route('urgences.terminer', passage.id))">
                <Champ id="orientation" v-model="sortie.orientation" type="select" label="Orientation" required :options="[{ value: '', label: 'Choisir' }, ...orientations]" :error="sortie.errors.orientation" />
                <Champ id="compte_rendu" v-model="sortie.compte_rendu" type="textarea" rows="5" label="Compte rendu" :error="sortie.errors.compte_rendu" />
                <div class="flex justify-end"><Bouton type="submit" :disabled="sortie.processing">Terminer le passage</Bouton></div>
            </form>
        </Carte>
        <Carte v-else-if="!ouvert" :titre="`Sortie : ${passage.orientation}`" :aide="dateHeure(passage.sorti_le)"><p v-if="soignant" class="whitespace-pre-line text-sm">{{ passage.compte_rendu }}</p></Carte>
    </PageModule>
</template>
