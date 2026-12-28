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
    produits: Array,
});

const form = useForm({
    num_cmd: 'CMD-' + Math.floor(Math.random() * 1000000),
    date_creation: new Date().toISOString().split('T')[0],
    num_produit: '',
    nom_produit: '',
    prix_unit: '',
    qte: '',
    unite_mesure: '',
    prix_total: '0',
});

// Auto-fill product details when a product is selected
watch(() => form.num_produit, (newNum) => {
    if (newNum) {
        const produit = props.produits.find(p => p.id_prod === newNum);
        if (produit) {
            form.nom_produit = produit.designation_prod;
            form.prix_unit = produit.prix_unitaire.toString();
            form.unite_mesure = produit.unite_mesure || 'Boîte';
            calculateTotal();
        }
    }
});

// Auto-calculate total price
const calculateTotal = () => {
    const qte = parseFloat(form.qte) || 0;
    const prix = parseFloat(form.prix_unit) || 0;
    form.prix_total = (qte * prix).toString();
};

watch(() => form.qte, calculateTotal);
watch(() => form.prix_unit, calculateTotal);

const submit = () => {
    form.post(route('commandes.store'));
};
</script>

<template>
    <Head title="Créer Commande" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('commandes.index')" class="text-secondary-500 hover:text-secondary-700 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Nouveau Bon de Commande</h2>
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
                                    <svg class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Détails de la Commande
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <InputLabel for="num_cmd" value="Numéro de Commande" />
                                        <TextInput id="num_cmd" type="text" class="mt-2 block w-full bg-secondary-50" v-model="form.num_cmd" readonly />
                                        <InputError class="mt-2" :message="form.errors.num_cmd" />
                                    </div>
                                    <div>
                                        <InputLabel for="date_creation" value="Date de Commande" />
                                        <TextInput id="date_creation" type="date" class="mt-2 block w-full" v-model="form.date_creation" required />
                                        <InputError class="mt-2" :message="form.errors.date_creation" />
                                    </div>
                                    
                                    <div class="md:col-span-2">
                                        <InputLabel for="num_produit" value="Sélectionner le Produit" />
                                        <select
                                            id="num_produit"
                                            v-model="form.num_produit"
                                            class="mt-2 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-xl shadow-sm sm:text-sm text-secondary-900 bg-white px-4"
                                            required
                                        >
                                            <option value="" disabled>-- Choisir un produit --</option>
                                            <option v-for="produit in produits" :key="produit.id" :value="produit.id_prod">
                                                {{ produit.designation_prod }} ({{ produit.prix_unitaire }}$)
                                            </option>
                                        </select>
                                        <p v-if="produits.length === 0" class="mt-2 text-sm text-rose-500 font-medium">Veuillez d'abord enregistrer des produits dans la base.</p>
                                        <InputError class="mt-2" :message="form.errors.num_produit" />
                                    </div>

                                    <div class="hidden">
                                        <TextInput id="nom_produit" type="hidden" v-model="form.nom_produit" />
                                        <TextInput id="unite_mesure" type="hidden" v-model="form.unite_mesure" />
                                    </div>

                                    <div>
                                        <InputLabel for="prix_unit" value="Prix Unitaire ($)" />
                                        <TextInput id="prix_unit" type="number" step="0.01" class="mt-2 block w-full" v-model="form.prix_unit" required />
                                        <InputError class="mt-2" :message="form.errors.prix_unit" />
                                    </div>

                                    <div>
                                        <InputLabel for="qte" value="Quantité" />
                                        <TextInput id="qte" type="number" class="mt-2 block w-full" v-model="form.qte" required />
                                        <InputError class="mt-2" :message="form.errors.qte" />
                                    </div>

                                    <div class="md:col-span-2 bg-secondary-50 p-6 rounded-2xl border border-secondary-200 mt-4">
                                        <div class="flex items-center justify-between">
                                            <span class="text-base font-medium text-secondary-900">Prix Total de la Commande :</span>
                                            <span class="text-2xl font-bold text-emerald-600">{{ form.prix_total }} $</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-10 pt-6 border-t border-secondary-200 flex items-center justify-end gap-4">
                            <Link :href="route('commandes.index')" class="text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
                                Annuler
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing || produits.length === 0 }" :disabled="form.processing || produits.length === 0">
                                Créer la Commande
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>