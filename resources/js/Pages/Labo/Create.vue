<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    patients: Array,
});

const form = useForm({
    num_examen: 'EX-' + Math.floor(Math.random() * 1000000),
    patient_id: '',
    medecin_prescripteur: '',
    type_examen: 'Hématologie',
    description: '',
    statut: 'En attente',
});

const submit = () => {
    form.post(route('labo.store'));
};
</script>

<template>
    <Head title="Nouvel Examen" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Nouvel Examen de Laboratoire
                </h2>
                <Link :href="route('labo.index')" class="text-primary-600 hover:text-primary-700 font-medium">
                    Retour à la liste
                </Link>
            </div>
        </template>

        <div class="max-w-3xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-2xl border border-secondary-200">
                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <InputLabel for="patient_id" value="Patient" />
                        <select v-model="form.patient_id" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
                            <option value="">Sélectionnez un patient</option>
                            <option v-for="patient in patients" :key="patient.id" :value="patient.id">
                                {{ patient.nom_pat }}
                            </option>
                        </select>
                        <div v-if="form.errors.patient_id" class="text-red-500 text-xs mt-1">{{ form.errors.patient_id }}</div>
                    </div>

                    <div v-if="form.errors.num_examen" class="text-red-500 text-xs">{{ form.errors.num_examen }}</div>

                    <div>
                        <InputLabel for="type_examen" value="Type d'examen" />
                        <select v-model="form.type_examen" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
                            <option value="Hématologie">Hématologie</option>
                            <option value="Biochimie">Biochimie</option>
                            <option value="Microbiologie">Microbiologie</option>
                            <option value="Immunologie">Immunologie</option>
                        </select>
                    </div>

                    <div>
                        <InputLabel for="medecin_prescripteur" value="Médecin Prescripteur" />
                        <TextInput id="medecin_prescripteur" type="text" class="mt-1 block w-full" v-model="form.medecin_prescripteur" />
                    </div>

                    <div>
                        <InputLabel for="description" value="Description / Notes" />
                        <textarea id="description" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm" v-model="form.description" rows="3"></textarea>
                    </div>

                    <div class="flex items-center justify-end mt-4">
                        <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                            Créer l'examen
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
