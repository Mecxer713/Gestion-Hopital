<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps({
    fiches: Array,
    chambres: Array,
});

const form = useForm({
    dateCreation: new Date().toISOString().split('T')[0],
    numF: '', // Fiche ID / Number
    nomComplet: '',
    chambre_id: '',
    numero: '', // Chambre number
    localisation: '', // Chambre localisation
    motif: '',
});

// Auto-fill patient name when a fiche is selected
watch(() => form.numF, (newNumF) => {
    if (newNumF) {
        const fiche = props.fiches.find(f => f.numF === newNumF);
        if (fiche) {
            form.nomComplet = fiche.nomComplet;
        }
    } else {
        form.nomComplet = '';
    }
});

// Auto-fill chambre details when a chambre is selected
watch(() => form.chambre_id, (newId) => {
    if (newId) {
        const chambre = props.chambres.find(c => c.id === parseInt(newId));
        if (chambre) {
            form.numero = chambre.numero.toString();
            form.localisation = chambre.localisation;
        }
    } else {
        form.numero = '';
        form.localisation = '';
    }
});

const submit = () => {
    form.post(route('hebergements.store'));
};
</script>

<template>
    <Head title="Nouvelle Admission" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('hebergements.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Nouvelle Admission (Hospitalisation)</h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-3xl border border-secondary-200">
                    <form @submit.prevent="submit" class="p-8">
                        <div class="space-y-10">
                            
                            <!-- Informations du Patient -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Informations du Patient
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <InputLabel for="numF" value="Sélectionner le Patient (via sa Fiche Médicale)" />
                                        <select
                                            id="numF"
                                            v-model="form.numF"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4"
                                            required
                                        >
                                            <option value="" disabled>-- Choisir une fiche --</option>
                                            <option v-for="fiche in fiches" :key="fiche.id" :value="fiche.numF">
                                                {{ fiche.numF }} - {{ fiche.nomComplet }}
                                            </option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.numF" />
                                    </div>

                                    <div class="md:col-span-2">
                                        <InputLabel for="nomComplet" value="Nom du Patient" />
                                        <TextInput id="nomComplet" type="text" class="mt-2 block w-full bg-secondary-50 text-secondary-500" v-model="form.nomComplet" readonly required />
                                        <InputError class="mt-2" :message="form.errors.nomComplet" />
                                    </div>
                                </div>
                            </div>

                            <hr class="border-secondary-200">

                            <!-- Affectation Chambre -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    Affectation de la Chambre
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <InputLabel for="chambre_id" value="Sélectionner une Chambre Disponible" />
                                        <select
                                            id="chambre_id"
                                            v-model="form.chambre_id"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4"
                                            required
                                        >
                                            <option value="" disabled>-- Choisir une chambre --</option>
                                            <option v-for="chambre in chambres" :key="chambre.id" :value="chambre.id">
                                                Chambre {{ chambre.numero }} ({{ chambre.localisation }}) - Capacité: {{ chambre.capacite }} lit(s)
                                            </option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.chambre_id" />
                                        <p v-if="chambres.length === 0" class="mt-2 text-sm text-rose-500 font-medium">Aucune chambre disponible actuellement.</p>
                                    </div>
                                    
                                    <!-- Champs cachés requis par la BDD -->
                                    <div class="hidden">
                                        <TextInput id="numero" type="hidden" v-model="form.numero" />
                                        <TextInput id="localisation" type="hidden" v-model="form.localisation" />
                                    </div>

                                    <div>
                                        <InputLabel for="dateCreation" value="Date d'Entrée" />
                                        <TextInput id="dateCreation" type="date" class="mt-2 block w-full" v-model="form.dateCreation" required />
                                        <InputError class="mt-2" :message="form.errors.dateCreation" />
                                    </div>

                                    <div class="md:col-span-2">
                                        <InputLabel for="motif" value="Motif de l'hospitalisation" />
                                        <textarea id="motif" v-model="form.motif" rows="3" class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900" required placeholder="Saisissez la raison de l'admission du patient..."></textarea>
                                        <InputError class="mt-2" :message="form.errors.motif" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('hebergements.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
                                Annuler
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing || chambres.length === 0 }" :disabled="form.processing || chambres.length === 0">
                                Enregistrer l'Admission
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
