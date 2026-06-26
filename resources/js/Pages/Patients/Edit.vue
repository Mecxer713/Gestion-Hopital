<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    patient: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    nom_pat: props.patient.nom_pat,
    age_pat: props.patient.age_pat,
    tel_pat: props.patient.tel_pat,
    adresse_pat: props.patient.adresse_pat,
    type_pat: props.patient.type_pat,
    entreprise: props.patient.entreprise || '',
});

const submit = () => {
    form.put(route('patients.update', props.patient.id));
};
</script>

<template>
    <Head title="Modifier Patient" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">
                    Modifier Patient: {{ patient.nom_pat }}
                </h2>
                <Link :href="route('patients.index')" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                    &larr; Retour à la liste
                </Link>
            </div>
        </template>

        <div class="max-w-3xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow rounded-2xl overflow-hidden">
                <form @submit.prevent="submit" class="p-8">
                    <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-2">
                        
                        <!-- Nom Complet -->
                        <div class="sm:col-span-2">
                            <label for="nom_pat" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nom Complet</label>
                            <div class="mt-1">
                                <input v-model="form.nom_pat" type="text" id="nom_pat" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white" required>
                            </div>
                            <div v-if="form.errors.nom_pat" class="text-sm text-red-600 mt-1">{{ form.errors.nom_pat }}</div>
                        </div>

                        <!-- Âge -->
                        <div>
                            <label for="age_pat" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Âge</label>
                            <div class="mt-1">
                                <input v-model="form.age_pat" type="text" id="age_pat" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white" required>
                            </div>
                            <div v-if="form.errors.age_pat" class="text-sm text-red-600 mt-1">{{ form.errors.age_pat }}</div>
                        </div>

                        <!-- Téléphone -->
                        <div>
                            <label for="tel_pat" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Téléphone</label>
                            <div class="mt-1">
                                <input v-model="form.tel_pat" type="text" id="tel_pat" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white" required>
                            </div>
                            <div v-if="form.errors.tel_pat" class="text-sm text-red-600 mt-1">{{ form.errors.tel_pat }}</div>
                        </div>

                        <!-- Adresse -->
                        <div class="sm:col-span-2">
                            <label for="adresse_pat" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Adresse</label>
                            <div class="mt-1">
                                <input v-model="form.adresse_pat" type="text" id="adresse_pat" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white" required>
                            </div>
                            <div v-if="form.errors.adresse_pat" class="text-sm text-red-600 mt-1">{{ form.errors.adresse_pat }}</div>
                        </div>

                        <!-- Type de Patient -->
                        <div>
                            <label for="type_pat" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Catégorie (Type)</label>
                            <div class="mt-1">
                                <select v-model="form.type_pat" id="type_pat" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white">
                                    <option value="Abonné">Abonné</option>
                                    <option value="Privé">Privé</option>
                                </select>
                            </div>
                            <div v-if="form.errors.type_pat" class="text-sm text-red-600 mt-1">{{ form.errors.type_pat }}</div>
                        </div>

                        <!-- Entreprise -->
                        <div>
                            <label for="entreprise" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Entreprise (Si abonné)</label>
                            <div class="mt-1">
                                <input v-model="form.entreprise" type="text" id="entreprise" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 dark:border-gray-600 rounded-xl dark:bg-gray-700 dark:text-white" :disabled="form.type_pat === 'Privé'">
                            </div>
                            <div v-if="form.errors.entreprise" class="text-sm text-red-600 mt-1">{{ form.errors.entreprise }}</div>
                        </div>

                    </div>

                    <div class="mt-8 border-t border-gray-200 dark:border-gray-700 pt-5 flex justify-end">
                        <Link :href="route('patients.index')" class="bg-white dark:bg-gray-700 py-2 px-4 border border-gray-300 dark:border-gray-600 rounded-xl shadow-sm text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 mr-3">
                            Annuler
                        </Link>
                        <button type="submit" :disabled="form.processing" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50">
                            Mettre à jour le Patient
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
