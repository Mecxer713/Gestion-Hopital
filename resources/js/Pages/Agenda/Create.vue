<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    patients: Array,
    medecins: Array,
});

const form = useForm({
    patient_id: '',
    medecin_id: '',
    date_heure: '',
    motif: '',
    statut: 'Planifié',
});

const submit = () => {
    form.post(route('rendezvous.store'));
};
</script>

<template>
    <Head title="Nouveau Rendez-vous" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Nouveau Rendez-vous</h2>
                <Link :href="route('rendezvous.index')" class="text-sm font-medium text-secondary-500 hover:text-secondary-700">
                    Retour à l'agenda
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                <form @submit.prevent="submit" class="p-6 sm:p-8 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Patient</label>
                            <select v-model="form.patient_id" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 px-4" required>
                                <option value="" disabled>Sélectionner un patient</option>
                                <option v-for="patient in patients" :key="patient.id" :value="patient.id">{{ patient.nom_patient }}</option>
                            </select>
                            <div v-if="form.errors.patient_id" class="text-red-500 text-xs mt-1">{{ form.errors.patient_id }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Médecin</label>
                            <select v-model="form.medecin_id" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 px-4" required>
                                <option value="" disabled>Sélectionner un médecin</option>
                                <option v-for="medecin in medecins" :key="medecin.id" :value="medecin.id">Dr. {{ medecin.name }}</option>
                            </select>
                            <div v-if="form.errors.medecin_id" class="text-red-500 text-xs mt-1">{{ form.errors.medecin_id }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Date et Heure</label>
                            <input v-model="form.date_heure" type="datetime-local" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500" required />
                            <div v-if="form.errors.date_heure" class="text-red-500 text-xs mt-1">{{ form.errors.date_heure }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Statut</label>
                            <select v-model="form.statut" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 px-4" required>
                                <option value="Planifié">Planifié</option>
                                <option value="Terminé">Terminé</option>
                                <option value="Annulé">Annulé</option>
                            </select>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-secondary-700">Motif</label>
                            <input v-model="form.motif" type="text" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500" placeholder="Ex: Consultation générale" required />
                            <div v-if="form.errors.motif" class="text-red-500 text-xs mt-1">{{ form.errors.motif }}</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end pt-4 border-t border-secondary-200">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center px-4 py-2 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 disabled:opacity-50">
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
