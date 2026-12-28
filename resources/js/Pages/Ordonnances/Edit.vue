<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    ordonnance: Object,
});

const form = useForm({
    num_ordonnance: props.ordonnance.num_ordonnance,
    nom_malade: props.ordonnance.nom_malade,
    age: props.ordonnance.age,
    sexe: props.ordonnance.sexe,
    poids: props.ordonnance.poids,
    datedes: props.ordonnance.datedes,
    nom_medecin: props.ordonnance.nom_medecin,
    medicaments: props.ordonnance.medicaments,
    prix_tot: props.ordonnance.prix_tot,
});

const submit = () => {
    form.put(route('ordonnances.update', props.ordonnance.id));
};
</script>

<template>
    <Head title="Modifier Ordonnance" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('ordonnances.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Modifier Ordonnance : {{ form.num_ordonnance }}</h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-3xl border border-secondary-200">
                    <form @submit.prevent="submit" class="p-8">
                        <div class="space-y-10">
                            
                            <!-- Infos Générales -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Informations de l'Ordonnance
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <InputLabel for="num_ordonnance" value="Numéro d'Ordonnance" />
                                        <TextInput id="num_ordonnance" type="text" class="mt-2 block w-full bg-secondary-50" v-model="form.num_ordonnance" readonly />
                                        <InputError class="mt-2" :message="form.errors.num_ordonnance" />
                                    </div>
                                    <div>
                                        <InputLabel for="datedes" value="Date" />
                                        <TextInput id="datedes" type="date" class="mt-2 block w-full" v-model="form.datedes" required />
                                        <InputError class="mt-2" :message="form.errors.datedes" />
                                    </div>
                                    <div>
                                        <InputLabel for="nom_medecin" value="Nom du Médecin" />
                                        <TextInput id="nom_medecin" type="text" class="mt-2 block w-full" v-model="form.nom_medecin" required />
                                        <InputError class="mt-2" :message="form.errors.nom_medecin" />
                                    </div>
                                </div>
                            </div>

                            <hr class="border-secondary-200">

                            <!-- Patient -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Informations du Patient
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <InputLabel for="nom_malade" value="Nom du Patient" />
                                        <TextInput id="nom_malade" type="text" class="mt-2 block w-full" v-model="form.nom_malade" required />
                                        <InputError class="mt-2" :message="form.errors.nom_malade" />
                                    </div>

                                    <div>
                                        <InputLabel for="age" value="Âge" />
                                        <TextInput id="age" type="number" class="mt-2 block w-full" v-model="form.age" required />
                                        <InputError class="mt-2" :message="form.errors.age" />
                                    </div>

                                    <div>
                                        <InputLabel for="sexe" value="Sexe" />
                                        <select id="sexe" v-model="form.sexe" class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4" required>
                                            <option value="M">Masculin</option>
                                            <option value="F">Féminin</option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.sexe" />
                                    </div>

                                    <div>
                                        <InputLabel for="poids" value="Poids (kg)" />
                                        <TextInput id="poids" type="number" step="0.01" class="mt-2 block w-full" v-model="form.poids" required />
                                        <InputError class="mt-2" :message="form.errors.poids" />
                                    </div>
                                </div>
                            </div>

                            <hr class="border-secondary-200">

                            <!-- Prescription -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                    </svg>
                                    Médicaments et Facturation
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <InputLabel for="medicaments" value="Médicaments prescrits" />
                                        <textarea id="medicaments" v-model="form.medicaments" rows="4" class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900" required></textarea>
                                        <InputError class="mt-2" :message="form.errors.medicaments" />
                                    </div>

                                    <div>
                                        <InputLabel for="prix_tot" value="Prix Total ($)" />
                                        <TextInput id="prix_tot" type="text" class="mt-2 block w-full font-semibold text-emerald-600" v-model="form.prix_tot" required />
                                        <InputError class="mt-2" :message="form.errors.prix_tot" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('ordonnances.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
                                Annuler
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Enregistrer les Modifications
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
