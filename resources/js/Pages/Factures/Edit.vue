<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    facture: Object,
    fiches: Array,
    devises: Array,
});

const form = useForm({
    num_facture: props.facture.num_facture,
    date_facture: props.facture.date_facture,
    nom_patient: props.facture.nom_patient,
    motif: props.facture.motif,
    montant_total: props.facture.montant_total,
    devise: props.facture.devise || props.devises[0],
    statut: props.facture.statut,
});

const submit = () => {
    form.put(route('factures.update', props.facture.id));
};
</script>

<template>
    <Head title="Modifier Facture" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('factures.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Modifier Facture : {{ form.num_facture }}</h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-3xl border border-secondary-200">
                    <form @submit.prevent="submit" class="p-8">
                        <div class="space-y-10">
                            
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Informations de la Facture
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <InputLabel for="num_facture" value="Numéro de Facture" />
                                        <TextInput id="num_facture" type="text" class="mt-2 block w-full bg-secondary-50 text-secondary-600 font-bold" v-model="form.num_facture" readonly />
                                        <InputError class="mt-2" :message="form.errors.num_facture" />
                                    </div>
                                    <div>
                                        <InputLabel for="date_facture" value="Date de Facturation" />
                                        <TextInput id="date_facture" type="date" class="mt-2 block w-full" v-model="form.date_facture" required />
                                        <InputError class="mt-2" :message="form.errors.date_facture" />
                                    </div>

                                    <div class="md:col-span-2">
                                        <InputLabel for="nom_patient" value="Nom du Patient (Facturé à)" />
                                        <TextInput id="nom_patient" type="text" class="mt-2 block w-full" v-model="form.nom_patient" required placeholder="Nom et prénom..." />
                                        <InputError class="mt-2" :message="form.errors.nom_patient" />
                                    </div>

                                    <div>
                                        <InputLabel for="motif" value="Motif" />
                                        <select
                                            id="motif"
                                            v-model="form.motif"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4"
                                            required
                                        >
                                            <option value="Consultation">Consultation</option>
                                            <option value="Hospitalisation">Hospitalisation</option>
                                            <option value="Laboratoire / Examens">Laboratoire / Examens</option>
                                            <option value="Pharmacie">Pharmacie</option>
                                            <option value="Autre">Autre...</option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.motif" />
                                    </div>

                                    <div>
                                        <InputLabel for="statut" value="Statut du Paiement" />
                                        <select
                                            id="statut"
                                            v-model="form.statut"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white font-bold px-4"
                                            required
                                        >
                                            <option value="En attente" class="text-amber-600">En attente</option>
                                            <option value="Payée" class="text-emerald-600">Payée</option>
                                            <option value="Annulée" class="text-rose-600">Annulée</option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.statut" />
                                    </div>

                                    <div class="md:col-span-2 bg-primary-50 p-6 rounded-2xl border border-primary-100 mt-4">
                                        <div class="flex items-center justify-between">
                                            <span class="text-lg font-medium text-secondary-900">Montant Total :</span>
                                            <div class="flex items-center gap-2 w-1/2">
                                                <input type="number" step="0.01" v-model="form.montant_total" id="montant_total" class="focus:ring-primary-500 focus:border-primary-500 block w-full pl-4 pr-3 sm:text-lg border-secondary-300 rounded-xl font-bold text-primary-700" placeholder="0.00" required>
                                                <select v-model="form.devise" id="devise" aria-label="Devise" class="border-secondary-300 rounded-xl font-bold text-secondary-900 focus:ring-primary-500 focus:border-primary-500">
                                                    <option v-for="d in devises" :key="d" :value="d">{{ d }}</option>
                                                </select>
                                            </div>
                                        </div>
                                        <InputError class="mt-2 text-right" :message="form.errors.montant_total || form.errors.devise" />
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('factures.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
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
