<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    reception: Object,
    commandes: Array,
});

const form = useForm({
    num_reception: props.reception.num_reception,
    num_produit: props.reception.num_produit,
    nom_produit: props.reception.nom_produit,
    qte_commande: props.reception.qte_commande,
    qte_receptionne: props.reception.qte_receptionne,
    unite_mesure: props.reception.unite_mesure,
    prix_total: props.reception.prix_total,
    numero_lot: props.reception.numero_lot || '',
    date_peremption: props.reception.date_peremption?.slice(0, 10) || '',
});

const submit = () => {
    form.put(route('receptions.update', props.reception.id));
};
</script>

<template>
    <Head title="Modifier Réception" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('receptions.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Modifier Réception : REC-{{ form.num_reception }}</h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-3xl border border-secondary-200">
                    <form @submit.prevent="submit" class="p-8">
                        <div class="space-y-10">
                            
                            <!-- Informations -->
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900 mb-6 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Modifier la Quantité Reçue
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                                    <div>
                                        <InputLabel for="num_reception" value="Numéro de Réception" />
                                        <TextInput id="num_reception" type="number" class="mt-2 block w-full bg-secondary-50" v-model="form.num_reception" readonly />
                                    </div>

                                    <div class="md:col-span-2">
                                        <InputLabel for="nom_produit" value="Produit Réceptionné" />
                                        <TextInput id="nom_produit" type="text" class="mt-2 block w-full bg-secondary-50 text-secondary-500" v-model="form.nom_produit" readonly required />
                                    </div>

                                    <div>
                                        <InputLabel for="qte_commande" value="Quantité Commandée" />
                                        <TextInput id="qte_commande" type="text" class="mt-2 block w-full bg-secondary-50 text-secondary-500" v-model="form.qte_commande" readonly required />
                                    </div>

                                    <div>
                                        <InputLabel for="qte_receptionne" value="Nouvelle Quantité Réellement Reçue" />
                                        <TextInput id="qte_receptionne" type="number" class="mt-2 block w-full border-emerald-300 focus:border-emerald-500 focus:ring-emerald-500" v-model="form.qte_receptionne" required />
                                        <p class="mt-1 text-xs text-secondary-500">Modifier cette valeur ajustera proportionnellement votre stock de produits.</p>
                                        <InputError class="mt-2" :message="form.errors.qte_receptionne" />
                                    </div>
                                    <div>
                                        <InputLabel for="numero_lot" value="Numéro de lot" />
                                        <TextInput id="numero_lot" type="text" class="mt-2 block w-full" v-model="form.numero_lot" />
                                        <InputError class="mt-2" :message="form.errors.numero_lot" />
                                    </div>
                                    <div>
                                        <InputLabel for="date_peremption" value="Date de péremption" />
                                        <TextInput id="date_peremption" type="date" class="mt-2 block w-full" v-model="form.date_peremption" />
                                        <p class="mt-1 text-xs text-secondary-500">Indispensable pour les médicaments : un lot périmé n'est plus délivré.</p>
                                        <InputError class="mt-2" :message="form.errors.date_peremption" />
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('receptions.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
                                Annuler
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Enregistrer et Ajuster le Stock
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
