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
    id_prod: '',
    designation_prod: '',
    nature: 'Médicament',
    unite_mesure: 'Pièce',
    prix_unitaire: '',
    quantite: '',
    date_expiration: '',
    nom_fournisseur: '',
    localisation: '',
    seuil_min: '',
    seuil_max: '',
});

const submit = () => { form.post(route('produits.store')); };
</script>

<template>
    <Head title="Nouveau Produit" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-3xl text-secondary-900 tracking-tight">Nouveau Produit</h2>
                    <p class="mt-1 text-sm text-secondary-500">Ajouter un nouveau produit ou médicament à la pharmacie.</p>
                </div>
                <Link :href="route('produits.index')">
                    <SecondaryButton>&larr; Retour à l'inventaire</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="max-w-5xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm ring-1 ring-secondary-200 rounded-3xl overflow-hidden">
                <div class="px-8 py-6 border-b border-secondary-100 bg-secondary-50/50">
                    <h3 class="text-base font-semibold leading-7 text-secondary-900">Fiche Produit</h3>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-secondary-500">Détails du produit, tarification et informations de stockage.</p>
                </div>

                <form @submit.prevent="submit" class="p-8">
                    <div class="grid grid-cols-1 gap-y-8 gap-x-6 sm:grid-cols-3">
                        
                        <!-- Identification -->
                        <div class="sm:col-span-3 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Identification du Produit</h4>
                        </div>

                        <div>
                            <InputLabel for="id_prod" value="ID Produit (Code Barre)" />
                            <TextInput id="id_prod" v-model="form.id_prod" type="text" class="mt-2" required placeholder="Ex: PRD-001" />
                            <InputError class="mt-2" :message="form.errors.id_prod" />
                        </div>
                        <div class="sm:col-span-2">
                            <InputLabel for="designation_prod" value="Désignation (Nom)" />
                            <TextInput id="designation_prod" v-model="form.designation_prod" type="text" class="mt-2" required placeholder="Ex: Paracétamol 500mg" />
                            <InputError class="mt-2" :message="form.errors.designation_prod" />
                        </div>

                        <div>
                            <InputLabel for="nom_fournisseur" value="Nom du Fournisseur" />
                            <TextInput id="nom_fournisseur" v-model="form.nom_fournisseur" type="text" class="mt-2" required placeholder="Fournisseur..." />
                            <InputError class="mt-2" :message="form.errors.nom_fournisseur" />
                        </div>
                        <div>
                            <InputLabel for="date_expiration" value="Date d'Expiration" />
                            <TextInput id="date_expiration" v-model="form.date_expiration" type="date" class="mt-2" required />
                            <InputError class="mt-2" :message="form.errors.date_expiration" />
                        </div>

                        <!-- Tarification & Mesure -->
                        <div class="sm:col-span-3 mt-4 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Stockage & Tarification</h4>
                        </div>

                        <div>
                            <InputLabel for="nature" value="Nature" />
                            <select id="nature" v-model="form.nature" class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6">
                                <option>Médicament</option>
                                <option>Consommable</option>
                                <option>Réactif</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.nature" />
                        </div>
                        <div>
                            <InputLabel for="unite_mesure" value="Unité de Mesure" />
                            <select id="unite_mesure" v-model="form.unite_mesure" class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all">
                                <option value="Pièce">Pièce (Bte/Plaquette)</option>
                                <option value="Litres">Litres</option>
                                <option value="Kg">Kg</option>
                                <option value="Mg">Mg</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.unite_mesure" />
                        </div>
                        <div>
                            <InputLabel for="prix_unitaire" value="Prix Unitaire ($/FC)" />
                            <TextInput id="prix_unitaire" v-model="form.prix_unitaire" type="number" step="0.01" class="mt-2" required placeholder="0.00" />
                            <InputError class="mt-2" :message="form.errors.prix_unitaire" />
                        </div>
                        <div>
                            <InputLabel for="localisation" value="Localisation (Rayon/Étagère)" />
                            <TextInput id="localisation" v-model="form.localisation" type="text" class="mt-2" required placeholder="Ex: Rayon A2" />
                            <InputError class="mt-2" :message="form.errors.localisation" />
                        </div>

                        <!-- Gestion de Stock -->
                        <div class="sm:col-span-3 mt-4 pb-2 border-b border-secondary-100">
                            <h4 class="text-sm font-bold text-primary-600 uppercase tracking-wider">Gestion des Quantités</h4>
                        </div>

                        <div>
                            <InputLabel for="quantite" value="Quantité Actuelle" />
                            <TextInput id="quantite" v-model="form.quantite" type="number" class="mt-2" required placeholder="0" />
                            <InputError class="mt-2" :message="form.errors.quantite" />
                        </div>
                        <div>
                            <InputLabel for="seuil_min" value="Seuil Minimum d'Alerte" />
                            <TextInput id="seuil_min" v-model="form.seuil_min" type="number" class="mt-2 text-orange-600 font-medium" required placeholder="Ex: 10" />
                            <InputError class="mt-2" :message="form.errors.seuil_min" />
                        </div>
                        <div>
                            <InputLabel for="seuil_max" value="Seuil Maximum (Capacité)" />
                            <TextInput id="seuil_max" v-model="form.seuil_max" type="number" class="mt-2 text-green-600 font-medium" required placeholder="Ex: 500" />
                            <InputError class="mt-2" :message="form.errors.seuil_max" />
                        </div>

                    </div>

                    <div class="mt-10 border-t border-secondary-100 pt-6 flex justify-end items-center gap-x-4">
                        <Link :href="route('produits.index')">
                            <SecondaryButton type="button">Annuler</SecondaryButton>
                        </Link>
                        <PrimaryButton type="submit" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                            <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Enregistrer le Produit
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>