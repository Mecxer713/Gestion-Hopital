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
    dateCreation: '',
    noms: '',
    email: '',
    telephone: '',
    adresse: '',
    categorie: 'Médecin',
    qualification: '',
    etatcivil: 'Célibataire',
    nombreEnfant: 0,
});

const submit = () => { form.post(route('agents.store')); };
</script>

<template>
    <Head title="Nouvel Agent" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-3xl text-secondary-900 tracking-tight">Nouvel Agent</h2>
                    <p class="mt-1 text-sm text-secondary-500">Ajouter un nouveau membre du personnel hospitalier.</p>
                </div>
                <Link :href="route('agents.index')">
                    <SecondaryButton>&larr; Retour à la liste</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="max-w-4xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm ring-1 ring-secondary-200 rounded-3xl overflow-hidden">
                <div class="px-8 py-6 border-b border-secondary-100 bg-secondary-50/50">
                    <h3 class="text-base font-semibold leading-7 text-secondary-900">Informations de l'Agent</h3>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-secondary-500">Veuillez fournir les détails professionnels et personnels de l'agent.</p>
                </div>

                <form @submit.prevent="submit" class="p-8">
                    <div class="grid grid-cols-1 gap-y-8 gap-x-6 sm:grid-cols-2">
                        
                        <div class="sm:col-span-2 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Identité & Contact</h4>
                        </div>

                        <div class="sm:col-span-2">
                            <InputLabel for="noms" value="Noms Complets" />
                            <TextInput id="noms" v-model="form.noms" type="text" class="mt-2" required placeholder="Ex: Dr. Martin Leblanc" />
                            <InputError class="mt-2" :message="form.errors.noms" />
                        </div>
                        <div class="sm:col-span-2">
                            <InputLabel for="email" value="E-mail de connexion" />
                            <TextInput id="email" v-model="form.email" type="email" class="mt-2" required placeholder="agent@hopital.cd" />
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>
                        <div>
                            <InputLabel for="telephone" value="Téléphone" />
                            <TextInput id="telephone" v-model="form.telephone" type="text" class="mt-2" required placeholder="+243..." />
                            <InputError class="mt-2" :message="form.errors.telephone" />
                        </div>
                        <div>
                            <InputLabel for="adresse" value="Adresse" />
                            <TextInput id="adresse" v-model="form.adresse" type="text" class="mt-2" required placeholder="Adresse de résidence..." />
                            <InputError class="mt-2" :message="form.errors.adresse" />
                        </div>

                        <div class="sm:col-span-2 mt-4 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Détails Professionnels</h4>
                        </div>

                        <div>
                            <InputLabel for="categorie" value="Catégorie Professionnelle" />
                            <select id="categorie" v-model="form.categorie" class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all">
                                <option value="Médecin">Médecin</option>
                                <option value="Infirmier">Infirmier(ère)</option>
                                <option value="Comptable">Comptable</option>
                                <option value="Pharmacien">Pharmacien</option>
                                <option value="Administratif">Administratif</option>
                                <option value="Réceptionniste">Réceptionniste</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.categorie" />
                        </div>
                        <div>
                            <InputLabel for="qualification" value="Qualification / Spécialité" />
                            <TextInput id="qualification" v-model="form.qualification" type="text" class="mt-2" required placeholder="Ex: Cardiologue" />
                            <InputError class="mt-2" :message="form.errors.qualification" />
                        </div>
                        <div>
                            <InputLabel for="dateCreation" value="Date d'embauche" />
                            <TextInput id="dateCreation" v-model="form.dateCreation" type="date" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.dateCreation" />
                        </div>

                        <div class="sm:col-span-2 mt-4 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">État Civil</h4>
                        </div>

                        <div>
                            <InputLabel for="etatcivil" value="État Civil" />
                            <select id="etatcivil" v-model="form.etatcivil" class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all">
                                <option value="Célibataire">Célibataire</option>
                                <option value="Marié(e)">Marié(e)</option>
                                <option value="Divorcé(e)">Divorcé(e)</option>
                                <option value="Veuf/Veuve">Veuf/Veuve</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.etatcivil" />
                        </div>
                        <div>
                            <InputLabel for="nombreEnfant" value="Nombre d'enfants" />
                            <TextInput id="nombreEnfant" v-model="form.nombreEnfant" type="number" min="0" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.nombreEnfant" />
                        </div>

                    </div>

                    <div class="mt-10 border-t border-secondary-100 pt-6 flex justify-end items-center gap-x-4">
                        <Link :href="route('agents.index')">
                            <SecondaryButton type="button">Annuler</SecondaryButton>
                        </Link>
                        <PrimaryButton type="submit" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                            <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Enregistrer l'Agent
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>