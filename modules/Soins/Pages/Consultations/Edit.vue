<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Validation from '@/Components/Validation.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({ item: Object, patients: Array, modifiable: Boolean });

const form = useForm({
    numF: props.item.numF,
    dateCreation: props.item.dateCreation,
    nomComplet: props.item.nomComplet,
    age: props.item.age,
    adresse: props.item.adresse,
    poids: props.item.poids,
    temperature: props.item.temperature,
    taille: props.item.taille,
    observation: props.item.observation,
    dateProchaine: props.item.dateProchaine,
    numP: props.item.numP,
});

// Reprend l'identité du dossier patient, sans ressaisie.
const remplirPatient = () => {
    const patient = props.patients.find((p) => p.id === form.numP);
    if (patient) {
        form.nomComplet = patient.nom_pat;
        form.age = patient.age_pat;
        form.adresse = patient.adresse_pat;
    }
};

const submit = () => { form.put(route('consultations.update', props.item.id)); };
</script>

<template>
    <Head title="Modifier Consultation" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-3xl text-secondary-900 tracking-tight">{{ modifiable ? 'Modifier la consultation' : 'Consultation' }}</h2>
                    <p class="mt-1 text-sm text-secondary-500">Mise à jour de la fiche N° {{ item.numF }} - Patient: {{ item.nomComplet }}</p>
                </div>
                <Link :href="route('consultations.index')">
                    <SecondaryButton>&larr; Retour à la liste</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="max-w-5xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm ring-1 ring-secondary-200 rounded-3xl overflow-hidden">
                <div class="px-8 py-6 border-b border-secondary-100 bg-secondary-50/50">
                    <h3 class="text-base font-semibold leading-7 text-secondary-900">Détails de la Consultation</h3>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-secondary-500">Mettez à jour les données cliniques et les observations du médecin.</p>
                </div>

                <form @submit.prevent="submit" class="p-8"><fieldset :disabled="!modifiable" class="contents">
                    <div class="grid grid-cols-1 gap-y-8 gap-x-6 sm:grid-cols-3">
                        
                        <!-- Informations de Base -->
                        <div class="sm:col-span-3 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Identification</h4>
                        </div>

                        <div>
                            <InputLabel for="numF" value="Numéro Fiche" />
                            <TextInput id="numF" v-model="form.numF" type="text" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.numF" />
                        </div>
                        <div>
                            <InputLabel for="numP" value="Patient" />
                            <select id="numP" v-model="form.numP" class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6" required @change="remplirPatient">
                                <option value="" disabled>Sélectionner un patient</option>
                                <option v-for="p in patients" :key="p.id" :value="p.id">{{ p.nom_pat }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.numP" />
                        </div>
                        <div>
                            <InputLabel for="nomComplet" value="Nom Complet du Patient" />
                            <TextInput id="nomComplet" v-model="form.nomComplet" type="text" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.nomComplet" />
                        </div>

                        <div>
                            <InputLabel for="dateCreation" value="Date Consultation" />
                            <TextInput id="dateCreation" v-model="form.dateCreation" type="date" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.dateCreation" />
                        </div>
                        <div class="sm:col-span-2">
                            <InputLabel for="adresse" value="Adresse" />
                            <TextInput id="adresse" v-model="form.adresse" type="text" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.adresse" />
                        </div>

                        <!-- Paramètres Vitaux -->
                        <div class="sm:col-span-3 mt-4 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Signes Vitaux</h4>
                        </div>

                        <div>
                            <InputLabel for="age" value="Âge" />
                            <TextInput id="age" v-model="form.age" type="number" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.age" />
                        </div>
                        <div>
                            <InputLabel for="poids" value="Poids (kg)" />
                            <TextInput id="poids" v-model="form.poids" type="number" step="0.01" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.poids" />
                        </div>
                        <div>
                            <InputLabel for="temperature" value="Température (°C)" />
                            <TextInput id="temperature" v-model="form.temperature" type="number" step="0.1" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.temperature" />
                        </div>
                        <div>
                            <InputLabel for="taille" value="Taille (cm)" />
                            <TextInput id="taille" v-model="form.taille" type="number" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.taille" />
                        </div>

                        <!-- Observations -->
                        <div class="sm:col-span-3 mt-4 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Examen & Suivi</h4>
                        </div>

                        <div class="sm:col-span-2">
                            <InputLabel for="observation" value="Observations / Diagnostic" />
                            <textarea 
                                id="observation" 
                                v-model="form.observation" 
                                rows="3" 
                                class="mt-2 block w-full rounded-xl border-0 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 placeholder:text-secondary-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all"
                                required 
                            ></textarea>
                            <InputError class="mt-2" :message="form.errors.observation" />
                        </div>
                        
                        <div>
                            <InputLabel for="dateProchaine" value="Prochain Rendez-vous" />
                            <TextInput id="dateProchaine" v-model="form.dateProchaine" type="date" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.dateProchaine" />
                        </div>

                    </div>

                    <div class="mt-10 border-t border-secondary-100 pt-6 flex justify-end items-center gap-x-4">
                        <Link :href="route('consultations.index')">
                            <SecondaryButton type="button">Annuler</SecondaryButton>
                        </Link>
                        <PrimaryButton type="submit" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                            <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Mettre à jour la Fiche
                        </PrimaryButton>
                    </div>
                </fieldset></form>
            </div>
            <Validation class="mt-6" :piece="item" valider="consultations.valider" avenant="consultations.avenant" />
        </div>
    </AuthenticatedLayout>
</template>