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
    commandes: Array,
});

const form = useForm({
    num_reception: Math.floor(Math.random() * 1000000), // Entier pour matcher la DB
    commande_id: '', // Just for UI select
    num_produit: '',
    nom_produit: '',
    qte_commande: '',
    qte_receptionne: '',
    unite_mesure: '',
    prix_total: '0',
    numero_lot: '',
    date_peremption: '',
});

// Auto-fill product details when a commande is selected
watch(() => form.commande_id, (newId) => {
    if (newId) {
        const commande = props.commandes.find(c => c.id === parseInt(newId));
        if (commande) {
            form.num_produit = commande.num_produit;
            form.nom_produit = commande.nom_produit;
            form.qte_commande = commande.qte;
            form.qte_receptionne = commande.qte; // Par défaut on reçoit tout
            form.unite_mesure = commande.unite_mesure;
            form.prix_total = commande.prix_total;
        }
    }
});

const submit = () => {
    form.post(route('receptions.store'));
};
</script>

<template>
    <Head title="Créer Réception" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('receptions.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Nouvelle Réception (Entrée en stock)</h2>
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
                                    Lier à une Commande
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    
                                    <div class="md:col-span-2">
                                        <InputLabel for="commande_id" value="Sélectionner la Commande reçue" />
                                        <select
                                            id="commande_id"
                                            v-model="form.commande_id"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4"
                                            required
                                        >
                                            <option value="" disabled>-- Choisir une commande --</option>
                                            <option v-for="commande in commandes" :key="commande.id" :value="commande.id">
                                                {{ commande.num_cmd }} - {{ commande.nom_produit }} ({{ commande.qte }} {{ commande.unite_mesure }})
                                            </option>
                                        </select>
                                        <p v-if="commandes.length === 0" class="mt-2 text-sm text-rose-500 font-medium">Aucune commande disponible.</p>
                                    </div>

                                    <div>
                                        <InputLabel for="num_reception" value="Numéro de Réception" />
                                        <TextInput id="num_reception" type="number" class="mt-2 block w-full bg-secondary-50" v-model="form.num_reception" readonly />
                                        <InputError class="mt-2" :message="form.errors.num_reception" />
                                    </div>

                                    <!-- Champs auto-remplis -->
                                    <div class="hidden">
                                        <TextInput id="num_produit" type="hidden" v-model="form.num_produit" />
                                        <TextInput id="unite_mesure" type="hidden" v-model="form.unite_mesure" />
                                        <TextInput id="prix_total" type="hidden" v-model="form.prix_total" />
                                    </div>

                                    <div class="md:col-span-2">
                                        <InputLabel for="nom_produit" value="Produit à Réceptionner" />
                                        <TextInput id="nom_produit" type="text" class="mt-2 block w-full bg-secondary-50 text-secondary-500" v-model="form.nom_produit" readonly required />
                                        <InputError class="mt-2" :message="form.errors.nom_produit" />
                                    </div>

                                    <div>
                                        <InputLabel for="qte_commande" value="Quantité Commandée" />
                                        <TextInput id="qte_commande" type="text" class="mt-2 block w-full bg-secondary-50 text-secondary-500" v-model="form.qte_commande" readonly required />
                                        <InputError class="mt-2" :message="form.errors.qte_commande" />
                                    </div>

                                    <div>
                                        <InputLabel for="qte_receptionne" value="Quantité Réellement Reçue" />
                                        <TextInput id="qte_receptionne" type="number" class="mt-2 block w-full border-emerald-300 focus:border-emerald-500 focus:ring-emerald-500" v-model="form.qte_receptionne" required />
                                        <p class="mt-1 text-xs text-secondary-500">Ajustez cette valeur si la livraison est partielle.</p>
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
                            <PrimaryButton :class="{ 'opacity-25': form.processing || commandes.length === 0 }" :disabled="form.processing || commandes.length === 0">
                                Valider la Réception & Mettre à jour le stock
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
