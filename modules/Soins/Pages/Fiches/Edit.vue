<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Validation from '@/Components/Validation.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps({
    fiche: Object,
    patients: Array,
});

const form = useForm({
    numF: props.fiche.numF,
    dateCreation: props.fiche.dateCreation,
    numP: props.fiche.numP,
    nomComplet: props.fiche.nomComplet,
    age: props.fiche.age,
    adresse: props.fiche.adresse,
    poids: props.fiche.poids,
    temperature: props.fiche.temperature,
    taille: props.fiche.taille,
});

// Auto-fill patient details when a patient is selected (if changed during edit)
watch(() => form.numP, (newId) => {
    if (newId) {
        const patient = props.patients.find(p => p.id === parseInt(newId));
        if (patient) {
            form.nomComplet = patient.nom_pat;
            form.age = patient.age_pat;
            form.adresse = patient.adresse_pat;
        }
    }
});

const submit = () => {
    form.put(route('fiches.update', props.fiche.id));
};
</script>

<template>
    <Head title="Modifier Fiche Médicale" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('fiches.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Modifier Fiche : {{ form.numF }}</h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-3xl border border-secondary-200">
                    <form @submit.prevent="submit" class="p-8"><fieldset :disabled="!!fiche.valide_le" class="contents">
                        <div class="space-y-10">
                            
                            <!-- Identification -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Identification du Patient
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <InputLabel for="numP" value="Patient" />
                                        <select
                                            id="numP"
                                            v-model="form.numP"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4"
                                            required
                                        >
                                            <option v-for="patient in patients" :key="patient.id" :value="patient.id">
                                                {{ patient.nom_pat }} ({{ patient.age_pat }} ans)
                                            </option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.numP" />
                                    </div>

                                    <div>
                                        <InputLabel for="numF" value="Numéro de Fiche" />
                                        <TextInput id="numF" type="text" class="mt-2 block w-full" v-model="form.numF" required />
                                        <InputError class="mt-2" :message="form.errors.numF" />
                                    </div>

                                    <div>
                                        <InputLabel for="dateCreation" value="Date de Triage" />
                                        <TextInput id="dateCreation" type="date" class="mt-2 block w-full" v-model="form.dateCreation" required />
                                        <InputError class="mt-2" :message="form.errors.dateCreation" />
                                    </div>
                                </div>
                            </div>

                            <hr class="border-secondary-200">

                            <!-- Constantes Vitales -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                    Constantes Vitales
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div>
                                        <InputLabel for="poids" value="Poids (kg)" />
                                        <div class="mt-2 relative rounded-xl shadow-sm">
                                            <TextInput id="poids" type="number" step="0.01" class="block w-full pr-10" v-model="form.poids" required />
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                <span class="text-secondary-500 sm:text-sm">kg</span>
                                            </div>
                                        </div>
                                        <InputError class="mt-2" :message="form.errors.poids" />
                                    </div>

                                    <div>
                                        <InputLabel for="temperature" value="Température (°C)" />
                                        <div class="mt-2 relative rounded-xl shadow-sm">
                                            <TextInput id="temperature" type="number" step="0.1" class="block w-full pr-10" v-model="form.temperature" required />
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                <span class="text-secondary-500 sm:text-sm">°C</span>
                                            </div>
                                        </div>
                                        <InputError class="mt-2" :message="form.errors.temperature" />
                                    </div>

                                    <div>
                                        <InputLabel for="taille" value="Taille (m)" />
                                        <div class="mt-2 relative rounded-xl shadow-sm">
                                            <TextInput id="taille" type="number" step="0.01" class="block w-full pr-10" v-model="form.taille" required />
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                <span class="text-secondary-500 sm:text-sm">m</span>
                                            </div>
                                        </div>
                                        <InputError class="mt-2" :message="form.errors.taille" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('fiches.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
                                Annuler
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Mettre à jour la Fiche
                            </PrimaryButton>
                        </div>
                    </fieldset></form>
                </div>
            <Validation class="mt-6" :piece="fiche" valider="fiches.valider" aide="Après la validation, cette fiche ne se modifie plus." />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
