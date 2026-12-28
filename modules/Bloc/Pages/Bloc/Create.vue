<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import FormulaireIntervention from '@modules/Bloc/Components/FormulaireIntervention.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';

const props = defineProps({ patient: Object, salles: Array, medecins: Array, personnel: Array, types: Array, anesthesies: Array, fonctions: Array });
const form = useForm({ patient_id: props.patient?.id ?? null, intitule: '', type: props.types[0], anesthesie: null, salle_id: null, chirurgien_id: null, debut: '', duree: 60, urgente: false, equipe: [] });
</script>

<template>
    <PageModule titre="Programmer une intervention" sous-titre="La salle, le chirurgien et l'équipe doivent être libres pendant toute la durée." :retour="route('bloc.index')" largeur="max-w-5xl">
        <p v-if="!salles.length" class="rounded-2xl border border-warning-200 bg-warning-50 p-4 text-sm text-warning-900">Aucune salle n'est encore enregistrée. <Bouton variante="neutre" :href="route('salles-bloc.index')">Ajouter une salle</Bouton></p>
        <Carte>
            <form class="grid items-start gap-5 sm:grid-cols-4" @submit.prevent="form.post(route('bloc.store'))">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-4" :initial="patient" :error="form.errors.patient_id" />
                <FormulaireIntervention v-bind="{ form, salles, medecins, personnel, types, anesthesies, fonctions }" />
                <div class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="form.processing">Programmer</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
