<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date } from '@/format';

const props = defineProps({ doublons: Array, documents: Array });

const garde = reactive(Object.fromEntries(props.doublons.map((g) => [g[0].id, g[0].id])));
const choix = reactive({});

const fusionner = (groupe, doublon) => {
    const cible = groupe.find((p) => p.id === garde[groupe[0].id]);
    if (confirm(`Verser le dossier ${doublon.num_dossier} dans ${cible.num_dossier} (${cible.nom_pat}) ? Le dossier ${doublon.num_dossier} sera archivé.`)) {
        router.post(route('patients.fusionner', cible.id), { doublon_id: doublon.id }, { preserveScroll: true });
    }
};
const relier = (doc) => router.post(route('patients.relier'), { type: doc.type, id: doc.id, patient_id: choix[`${doc.type}-${doc.id}`] }, { preserveScroll: true });
</script>

<template>
    <PageModule titre="Qualité des dossiers" sous-titre="Dossiers en double et anciens documents sans patient." :retour="route('patients.index')">
        <Carte titre="Dossiers qui semblent en double" aide="Même nom et même téléphone, ou âge proche. Vérifiez l'identité avant de fusionner.">
            <p v-if="!doublons.length" class="text-sm text-secondary-500">Aucun doublon détecté.</p>
            <div v-for="groupe in doublons" :key="groupe[0].id" class="mb-4 rounded-xl border border-secondary-200 p-4">
                <div v-for="p in groupe" :key="p.id" class="flex flex-wrap items-center justify-between gap-3 py-2">
                    <label class="flex items-center gap-3 text-sm">
                        <input v-model="garde[groupe[0].id]" type="radio" :value="p.id" class="text-primary-600 focus:ring-primary-600">
                        <span><Link class="font-semibold text-primary-700 hover:underline" :href="route('patients.show', p.id)">{{ p.num_dossier }}</Link> {{ p.nom_pat }} · {{ p.age }} · {{ p.tel_pat }} · créé le {{ date(p.cree_le) }}</span>
                    </label>
                    <span v-if="garde[groupe[0].id] === p.id" class="text-sm font-medium text-emerald-700">Dossier conservé</span>
                    <Bouton v-else variante="neutre" @click="fusionner(groupe, p)">Verser dans le dossier conservé</Bouton>
                </div>
            </div>
        </Carte>

        <Carte titre="Documents sans patient" aide="Ces factures et ordonnances ne portaient qu'un nom, et aucun ou plusieurs patients correspondaient.">
            <TableauSimple :colonnes="[{ key: 'numero', label: 'Document' }, { key: 'date', label: 'Date' }, { key: 'nom', label: 'Nom inscrit' }, { key: 'patient', label: 'Relier au dossier' }]" :lignes="documents.map((d) => ({ ...d, cle: `${d.type}-${d.id}` }))" vide="Tous les documents sont reliés à un patient.">
                <template #date="{ ligne }">{{ date(ligne.date) }}</template>
                <template #patient="{ ligne }">
                    <div class="flex min-w-72 items-end gap-2">
                        <PatientSelect :id="ligne.cle" v-model="choix[ligne.cle]" class="flex-1" label="" />
                        <Bouton :disabled="!choix[ligne.cle]" @click="relier(ligne)">Relier</Bouton>
                    </div>
                </template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
