<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    fournisseur: Object,
});

const form = useForm({
    dateCreation: props.fournisseur.dateCreation,
    nom_four: props.fournisseur.nom_four,
    adresse: props.fournisseur.adresse,
    telephone: props.fournisseur.telephone,
});

const submit = () => {
    form.put(route('fournisseurs.update', props.fournisseur.id));
};
</script>

<template>
    <Head title="Modifier Fournisseur" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('fournisseurs.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Modifier Fournisseur : {{ form.nom_four }}</h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-3xl border border-secondary-200">
                    <form @submit.prevent="submit" class="p-8">
                        <div class="space-y-8">
                            
                            <!-- Informations -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    Informations du Fournisseur
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <InputLabel for="nom_four" value="Nom de l'Entreprise / Fournisseur" />
                                        <TextInput id="nom_four" type="text" class="mt-2 block w-full" v-model="form.nom_four" required />
                                        <InputError class="mt-2" :message="form.errors.nom_four" />
                                    </div>

                                    <div>
                                        <InputLabel for="telephone" value="Téléphone" />
                                        <TextInput id="telephone" type="text" class="mt-2 block w-full" v-model="form.telephone" required />
                                        <InputError class="mt-2" :message="form.errors.telephone" />
                                    </div>

                                    <div>
                                        <InputLabel for="dateCreation" value="Date d'Enregistrement" />
                                        <TextInput id="dateCreation" type="date" class="mt-2 block w-full" v-model="form.dateCreation" required />
                                        <InputError class="mt-2" :message="form.errors.dateCreation" />
                                    </div>

                                    <div class="md:col-span-2">
                                        <InputLabel for="adresse" value="Adresse Physique" />
                                        <textarea id="adresse" v-model="form.adresse" rows="3" class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900" required></textarea>
                                        <InputError class="mt-2" :message="form.errors.adresse" />
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('fournisseurs.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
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
