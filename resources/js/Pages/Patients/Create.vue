<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const form = useForm({
    nom_pat: '',
    age_pat: '',
    tel_pat: '',
    adresse_pat: '',
    email: '',
    type_pat: 'Abonné',
    entreprise: '',
});

const submit = () => {
    form.post(route('patients.store'));
};
</script>

<template>
    <Head title="Nouveau Patient" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-3xl text-secondary-900 tracking-tight">Nouveau Patient</h2>
                    <p class="mt-1 text-sm text-secondary-500">Ajouter un nouveau patient au système hospitalier.</p>
                </div>
                <Link :href="route('patients.index')">
                    <SecondaryButton>&larr; Retour à la liste</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="max-w-4xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm ring-1 ring-secondary-200 rounded-3xl overflow-hidden">
                <div class="px-8 py-6 border-b border-secondary-100 bg-secondary-50/50">
                    <h3 class="text-base font-semibold leading-7 text-secondary-900">Informations Personnelles</h3>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-secondary-500">Veuillez remplir les informations d'identification du patient.</p>
                </div>

                <form @submit.prevent="submit" class="p-8">
                    <div class="grid grid-cols-1 gap-y-8 gap-x-6 sm:grid-cols-2">
                        
                        <!-- Nom Complet -->
                        <div class="sm:col-span-2">
                            <InputLabel for="nom_pat" value="Nom Complet" />
                            <TextInput
                                id="nom_pat"
                                v-model="form.nom_pat"
                                type="text"
                                class="mt-2"
                                required
                                placeholder="Ex: Jean Dupont"
                            />
                            <InputError class="mt-2" :message="form.errors.nom_pat" />
                        </div>

                        <!-- Âge -->
                        <div>
                            <InputLabel for="age_pat" value="Âge" />
                            <TextInput
                                id="age_pat"
                                v-model="form.age_pat"
                                type="number"
                                class="mt-2"
                                required
                                placeholder="Ex: 34"
                            />
                            <InputError class="mt-2" :message="form.errors.age_pat" />
                        </div>

                        <!-- Téléphone -->
                        <div>
                            <InputLabel for="tel_pat" value="Téléphone" />
                            <TextInput
                                id="tel_pat"
                                v-model="form.tel_pat"
                                type="text"
                                class="mt-2"
                                required
                                placeholder="Ex: +243..."
                            />
                            <InputError class="mt-2" :message="form.errors.tel_pat" />
                        </div>

                        <!-- E-mail -->
                        <div>
                            <InputLabel for="email" value="E-mail (pour les rappels de rendez-vous)" />
                            <TextInput id="email" v-model="form.email" type="email" class="mt-2" placeholder="Facultatif" />
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <!-- Adresse -->
                        <div class="sm:col-span-2">
                            <InputLabel for="adresse_pat" value="Adresse" />
                            <TextInput
                                id="adresse_pat"
                                v-model="form.adresse_pat"
                                type="text"
                                class="mt-2"
                                required
                                placeholder="Ex: 15 Avenue de la Paix"
                            />
                            <InputError class="mt-2" :message="form.errors.adresse_pat" />
                        </div>

                        <!-- Type de Patient -->
                        <div>
                            <InputLabel for="type_pat" value="Catégorie (Type)" />
                            <select 
                                v-model="form.type_pat" 
                                id="type_pat" 
                                class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all"
                            >
                                <option value="Abonné">Abonné</option>
                                <option value="Privé">Privé</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.type_pat" />
                        </div>

                        <!-- Entreprise -->
                        <div>
                            <InputLabel for="entreprise" value="Entreprise (Si abonné)" />
                            <TextInput
                                id="entreprise"
                                v-model="form.entreprise"
                                type="text"
                                class="mt-2"
                                :disabled="form.type_pat === 'Privé'"
                                placeholder="Nom de l'entreprise..."
                            />
                            <InputError class="mt-2" :message="form.errors.entreprise" />
                        </div>

                    </div>

                    <div class="mt-10 border-t border-secondary-100 pt-6 flex justify-end items-center gap-x-4">
                        <Link :href="route('patients.index')">
                            <SecondaryButton type="button">Annuler</SecondaryButton>
                        </Link>
                        <PrimaryButton type="submit" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                            <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Enregistrer le Patient
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
