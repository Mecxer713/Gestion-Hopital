<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import { aujourdhui } from '@/format';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';
import CodeSelect from '../../Components/CodeSelect.vue';

const props = defineProps({ patient: Object, types: Array, certitudes: Array, catalogue_vide: Boolean });
const form = useForm({ patient_id: props.patient?.id ?? null, code_diagnostic_id: null, date: aujourdhui(), type: 'Principal', certitude: 'Suspecté', note: '' });
</script>

<template>
    <PageModule titre="Nouveau diagnostic" :retour="patient ? route('patients.show', patient.id) : route('diagnostics.index')" largeur="max-w-3xl">
        <p v-if="catalogue_vide" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Le catalogue des codes est vide. Un administrateur doit d'abord le charger, dans Diagnostics puis Catalogue des codes.</p>
        <Carte>
            <form class="grid items-start gap-5 sm:grid-cols-3" @submit.prevent="form.post(route('diagnostics.store'))">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-3" :initial="patient" :error="form.errors.patient_id" />
                <CodeSelect v-model="form.code_diagnostic_id" class="sm:col-span-3" :error="form.errors.code_diagnostic_id" />
                <Champ id="date" v-model="form.date" type="date" label="Date" required :max="aujourdhui()" :error="form.errors.date" />
                <Champ id="type" v-model="form.type" type="select" label="Type" :options="types" :error="form.errors.type" />
                <Champ id="certitude" v-model="form.certitude" type="select" label="Certitude" :options="certitudes" :error="form.errors.certitude" />
                <Champ id="note" v-model="form.note" type="textarea" class="sm:col-span-3" label="Note" :error="form.errors.note" />
                <div class="flex justify-end sm:col-span-3"><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
