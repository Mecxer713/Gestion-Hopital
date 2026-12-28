<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';
import FormulaireVisite from '@modules/Admissions/Components/FormulaireVisite.vue';

const props = defineProps({ patient: Object, types: Array, modes: Array, services: Array, medecins: Array });
const form = useForm({ patient_id: props.patient?.id ?? null, type: 'Consultation', service_id: null, medecin_id: null, motif: '', mode_arrivee: null, accompagnant: '' });
</script>

<template>
    <PageModule titre="Nouvelle admission" sous-titre="La visite ouvre le compte du patient. Une urgence ou une consultation le place aussi dans la file d'attente." :retour="route('admissions.index')" largeur="max-w-4xl">
        <Carte>
            <form class="grid items-start gap-5 sm:grid-cols-3" @submit.prevent="form.post(route('admissions.store'))">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-2" :initial="patient" :error="form.errors.patient_id" />
                <Bouton class="mt-7" variante="neutre" :href="route('patients.create')">Nouveau patient</Bouton>
                <FormulaireVisite :form="form" :types="types" :modes="modes" :services="services" :medecins="medecins" />
                <div class="flex justify-end sm:col-span-3"><Bouton type="submit" :disabled="form.processing">Admettre le patient</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
