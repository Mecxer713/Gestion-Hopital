<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    examen: Object,
    patients: Array,
    statuts: Array,
});

const form = useForm({
    num_examen: props.examen.num_examen,
    patient_id: props.examen.patient_id,
    medecin_prescripteur: props.examen.medecin_prescripteur || '',
    type_examen: props.examen.type_examen,
    description: props.examen.description || '',
    statut: props.examen.statut,
    resultats: props.examen.resultats.map((r) => ({
        parametre: r.parametre,
        valeur: r.valeur,
        unite: r.unite || '',
        valeur_reference: r.valeur_reference || '',
        interpretation: r.interpretation || '',
    })),
});

const champs = [
    { key: 'parametre', label: 'Paramètre', required: true },
    { key: 'valeur', label: 'Valeur', required: true },
    { key: 'unite', label: 'Unité' },
    { key: 'valeur_reference', label: 'Référence' },
    { key: 'interpretation', label: 'Interprétation' },
];

const ajouter = () => form.resultats.push({ parametre: '', valeur: '', unite: '', valeur_reference: '', interpretation: '' });

const submit = () => {
    form.put(route('labo.update', props.examen.id));
};
</script>

<template>
    <Head title="Modifier Examen" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Examen {{ examen.num_examen }}
                </h2>
                <Link :href="route('labo.index')" class="text-primary-600 hover:text-primary-700 font-medium">
                    Retour à la liste
                </Link>
            </div>
        </template>

        <div class="max-w-5xl mx-auto py-10 sm:px-6 lg:px-8">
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

                    <div>
                        <InputLabel for="statut" value="Statut" />
                        <select id="statut" v-model="form.statut" class="mt-1 block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
                            <option v-for="s in statuts" :key="s" :value="s">{{ s }}</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="font-semibold text-secondary-900">Résultats</h3>
                            <button type="button" class="text-sm font-medium text-primary-600 hover:text-primary-700" @click="ajouter">+ Ajouter un résultat</button>
                        </div>
                        <p v-if="!form.resultats.length" class="mt-2 text-sm text-secondary-500">Aucun résultat saisi.</p>
                        <div v-for="(resultat, i) in form.resultats" :key="i" class="mt-3 grid grid-cols-2 md:grid-cols-6 gap-2 items-end">
                            <div v-for="champ in champs" :key="champ.key">
                                <InputLabel :for="`${champ.key}_${i}`" :value="champ.label" />
                                <TextInput :id="`${champ.key}_${i}`" type="text" class="mt-1" v-model="resultat[champ.key]" :required="champ.required" />
                                <p v-if="form.errors[`resultats.${i}.${champ.key}`]" class="text-red-500 text-xs mt-1">{{ form.errors[`resultats.${i}.${champ.key}`] }}</p>
                            </div>
                            <button type="button" class="pb-3 text-sm font-medium text-danger-600 hover:text-danger-700" @click="form.resultats.splice(i, 1)">Retirer</button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end mt-4">
                        <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                            Enregistrer
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
