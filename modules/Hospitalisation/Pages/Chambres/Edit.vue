<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({ services: Array, devise: String,
    chambre: Object,
});

const form = useForm({
    service_id: props.chambre.service_id,
    prix_journalier: props.chambre.prix_journalier,
    numero: props.chambre.numero,
    localisation: props.chambre.localisation,
    capacite: props.chambre.capacite,
    etat: props.chambre.etat,
});

const submit = () => {
    form.put(route('chambres.update', props.chambre.id));
};
</script>

<template>
    <Head title="Modifier Chambre" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('chambres.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Modifier Chambre {{ form.numero }}</h2>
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
                                    <svg class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    Informations de la chambre
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <InputLabel for="numero" value="Numéro de Chambre" />
                                        <TextInput id="numero" type="number" class="mt-2 block w-full" v-model="form.numero" required />
                                        <InputError class="mt-2" :message="form.errors.numero" />
                                    </div>

                                    <div>
                                        <InputLabel for="localisation" value="Localisation / Pavillon" />
                                        <TextInput id="localisation" type="text" class="mt-2 block w-full" v-model="form.localisation" required />
                                        <InputError class="mt-2" :message="form.errors.localisation" />
                                    </div>

                                    <div>
                                        <InputLabel for="capacite" value="Capacité (Lits)" />
                                        <TextInput id="capacite" type="number" class="mt-2 block w-full" v-model="form.capacite" required min="1" />
                                        <InputError class="mt-2" :message="form.errors.capacite" />
                                    </div>

                                    <Champ id="service_id" v-model="form.service_id" type="select" label="Service" aide="Le personnel de ce service suit les patients de cette chambre." :options="[{ value: null, label: 'Aucun' }, ...services]" :error="form.errors.service_id" />

                                    <div>
                                        <InputLabel for="prix_journalier" :value="`Prix par journée (${devise})`" />
                                        <TextInput id="prix_journalier" type="number" min="0" step="0.01" class="mt-2 block w-full" v-model="form.prix_journalier" />
                                        <p class="mt-1 text-xs text-secondary-500">Sert à préparer la facture du séjour à la sortie du patient.</p>
                                        <InputError class="mt-2" :message="form.errors.prix_journalier" />
                                    </div>

                                    <div>
                                        <InputLabel for="etat" value="Statut" />
                                        <select id="etat" v-model="form.etat" class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4" required>
                                            <option :value="false">Disponible</option>
                                            <option :value="true">Occupée / Indisponible</option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.etat" />
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('chambres.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
                                Annuler
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Mettre à jour la Chambre
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
