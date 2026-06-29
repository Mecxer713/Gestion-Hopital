<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { CreditCard, Wallet, Banknote, ArrowLeft } from 'lucide-vue-next';

const props = defineProps({
    facture: {
        type: Object,
        required: true
    },
    default_telephone: {
        type: String,
        default: ''
    },
    allowed_currencies: {
        type: Array,
        default: () => ['USD', 'CDF', 'EUR']
    },
    default_currency: {
        type: String,
        default: 'USD'
    }
});

const form = useForm({
    payment_method: 'gopay',
    telephone: props.default_telephone,
    devise: props.default_currency
});

const submit = () => {
    form.post(route('factures.checkout.process', props.facture.id));
};
</script>

<template>
    <Head title="Choix du Paiement" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('factures.show', facture.id)" class="p-2 rounded-full hover:bg-secondary-100 transition-colors">
                    <ArrowLeft class="w-5 h-5 text-secondary-600" />
                </Link>
                <div>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Règlement de la Facture</h2>
                    <p class="text-sm text-secondary-500 mt-0.5">Choisissez le mode de paiement pour la facture {{ facture.num_facture }}</p>
                </div>
            </div>
        </template>

        <div class="max-w-3xl mx-auto space-y-6">
            <!-- Récapitulatif de la facture -->
            <div class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6">
                <h3 class="text-lg font-semibold text-secondary-900 mb-4">Récapitulatif</h3>
                
                <div class="flex justify-between items-center py-3 border-b border-secondary-100">
                    <span class="text-secondary-500">Patient</span>
                    <span class="font-medium text-secondary-900">{{ facture.nom_patient }}</span>
                </div>
                <div class="flex justify-between items-center py-3 border-b border-secondary-100">
                    <span class="text-secondary-500">Motif</span>
                    <span class="font-medium text-secondary-900">{{ facture.motif }}</span>
                </div>
                <div class="flex justify-between items-center py-4 mt-2">
                    <span class="text-lg font-semibold text-secondary-900">Total à Payer</span>
                    <span class="text-2xl font-bold text-primary-600 font-mono">{{ facture.montant_total }} $</span>
                </div>
            </div>

            <!-- Choix du mode de paiement et devise -->
            <form @submit.prevent="submit" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6">
                
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-secondary-900">Moyen de paiement</h3>
                    <div class="flex items-center gap-2">
                        <InputLabel for="devise" value="Devise" class="text-secondary-600 mb-0" />
                        <select 
                            id="devise" 
                            v-model="form.devise" 
                            class="border-secondary-200 rounded-lg text-sm shadow-sm focus:ring-primary-500 focus:border-primary-500 bg-secondary-50 font-medium text-secondary-900"
                        >
                            <option v-for="currency in allowed_currencies" :key="currency" :value="currency">{{ currency }}</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    
                    <!-- GoPay -->
                    <label class="relative flex flex-col items-center p-6 border-2 rounded-xl cursor-pointer hover:bg-secondary-50 transition-all duration-200"
                           :class="form.payment_method === 'gopay' ? 'border-primary-500 bg-primary-50' : 'border-secondary-200 bg-white'">
                        <input type="radio" v-model="form.payment_method" value="gopay" class="sr-only">
                        <Wallet class="w-8 h-8 mb-3" :class="form.payment_method === 'gopay' ? 'text-primary-600' : 'text-secondary-400'" />
                        <span class="font-semibold" :class="form.payment_method === 'gopay' ? 'text-primary-700' : 'text-secondary-700'">GoPay</span>
                        <span class="text-xs text-secondary-500 mt-1 text-center">Mobile Money & Cartes</span>
                    </label>

                    <!-- Espèces -->
                    <label class="relative flex flex-col items-center p-6 border-2 rounded-xl cursor-pointer hover:bg-secondary-50 transition-all duration-200"
                           :class="form.payment_method === 'cash' ? 'border-emerald-500 bg-emerald-50' : 'border-secondary-200 bg-white'">
                        <input type="radio" v-model="form.payment_method" value="cash" class="sr-only">
                        <Banknote class="w-8 h-8 mb-3" :class="form.payment_method === 'cash' ? 'text-emerald-600' : 'text-secondary-400'" />
                        <span class="font-semibold" :class="form.payment_method === 'cash' ? 'text-emerald-700' : 'text-secondary-700'">Espèces</span>
                        <span class="text-xs text-secondary-500 mt-1 text-center">Paiement au guichet</span>
                    </label>

                </div>

                <!-- Champ de numéro de téléphone pour GoPay -->
                <div v-if="form.payment_method === 'gopay'" class="mb-8 p-5 bg-primary-50/50 rounded-2xl border border-primary-100">
                    <InputLabel for="telephone" value="Numéro de téléphone (Mobile Money)" class="text-primary-900 mb-1" />
                    <TextInput
                        id="telephone"
                        type="tel"
                        class="mt-1 block w-full bg-white"
                        v-model="form.telephone"
                        required
                        placeholder="Ex: 0991234567"
                    />
                    <p class="text-xs text-primary-600 mt-2">Modifiez ce numéro s'il diffère du numéro habituel du patient.</p>
                </div>

                <div class="flex justify-end pt-4 border-t border-secondary-100">
                    <button 
                        type="submit" 
                        class="inline-flex items-center px-6 py-3 bg-primary-600 border border-transparent rounded-xl font-semibold text-sm text-white tracking-wide hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-all shadow-sm disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Confirmer le paiement
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
