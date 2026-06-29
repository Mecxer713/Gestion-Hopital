<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Checkbox from '@/Components/Checkbox.vue';

const props = defineProps({
    settings: {
        type: Object,
        required: true,
    }
});

const activeTab = ref('general');

const tabs = [
    { id: 'general', name: '🏥 Informations générales' },
    { id: 'financial', name: '💰 Paramètres financiers' },
    { id: 'fiscal', name: '🧾 Fiscalité' },
    { id: 'document', name: '🖨 Documents' },
    { id: 'notifications', name: '🔔 Notifications' },
    { id: 'security', name: '🔐 Sécurité' },
];

const generalForm = useForm({
    nom_firme: props.settings.general.nom_firme || '',
    adresse: props.settings.general.adresse || '',
    ville: props.settings.general.ville || '',
    province: props.settings.general.province || '',
    pays: props.settings.general.pays || '',
    telephone: props.settings.general.telephone || '',
    email: props.settings.general.email || '',
    site_web: props.settings.general.site_web || '',
});

const submitGeneral = () => {
    generalForm.post(route('settings.general.update'), {
        preserveScroll: true
    });
};

const financialForm = useForm({
    default_currency: props.settings.financial.default_currency || 'USD',
    allowed_currencies: props.settings.financial.allowed_currencies?.join(', ') || 'USD, CDF, EUR',
    decimal_places: props.settings.financial.decimal_places || 2,
    symbol_position: props.settings.financial.symbol_position || 'before',
});

const submitFinancial = () => {
    // Transformer la string des devises en tableau
    const currenciesArray = financialForm.allowed_currencies.split(',').map(s => s.trim()).filter(s => s);
    const formToSubmit = useForm({
        ...financialForm.data(),
        allowed_currencies: currenciesArray
    });
    formToSubmit.post(route('settings.financial.update'), {
        preserveScroll: true
    });
};

const fiscalForm = useForm({
    tva_enabled: props.settings.fiscal.tva_enabled || false,
    tva_rate: props.settings.fiscal.tva_rate || 16,
    tax_name: props.settings.fiscal.tax_name || 'TVA',
});

const submitFiscal = () => {
    fiscalForm.post(route('settings.fiscal.update'), {
        preserveScroll: true
    });
};

const documentForm = useForm({
    footer_text: props.settings.document.footer_text || '',
    legal_mentions: props.settings.document.legal_mentions || '',
    thank_you_message: props.settings.document.thank_you_message || '',
    bank_info: props.settings.document.bank_info || '',
    terms: props.settings.document.terms || '',
});

const submitDocument = () => {
    documentForm.post(route('settings.document.update'), {
        preserveScroll: true
    });
};

</script>

<template>
    <Head title="Paramètres de l'Hôpital" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Paramètres de l'Hôpital</h2>
        </template>

        <div class="max-w-7xl mx-auto flex flex-col md:flex-row gap-6">
            
            <!-- Sidebar Navigation des Paramètres -->
            <div class="w-full md:w-64 flex-shrink-0">
                <nav class="space-y-1">
                    <button 
                        v-for="tab in tabs" 
                        :key="tab.id"
                        @click="activeTab = tab.id"
                        class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors duration-150"
                        :class="activeTab === tab.id ? 'bg-primary-50 text-primary-700' : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900'"
                    >
                        {{ tab.name }}
                    </button>
                </nav>
            </div>

            <!-- Contenu de l'onglet actif -->
            <div class="flex-1">
                
                <!-- Informations Générales -->
                <div v-show="activeTab === 'general'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-6 border-b pb-4">Informations générales</h3>
                    
                    <form @submit.prevent="submitGeneral" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <InputLabel for="nom_firme" value="Nom de l'hôpital" />
                                <TextInput id="nom_firme" type="text" class="mt-1 block w-full" v-model="generalForm.nom_firme" required />
                            </div>
                            <div>
                                <InputLabel for="telephone" value="Téléphone principal" />
                                <TextInput id="telephone" type="text" class="mt-1 block w-full" v-model="generalForm.telephone" />
                            </div>
                            <div>
                                <InputLabel for="email" value="Adresse Email" />
                                <TextInput id="email" type="email" class="mt-1 block w-full" v-model="generalForm.email" />
                            </div>
                            <div>
                                <InputLabel for="site_web" value="Site Web" />
                                <TextInput id="site_web" type="text" class="mt-1 block w-full" v-model="generalForm.site_web" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="adresse" value="Adresse complète" />
                                <TextInput id="adresse" type="text" class="mt-1 block w-full" v-model="generalForm.adresse" />
                            </div>
                            <div>
                                <InputLabel for="ville" value="Ville" />
                                <TextInput id="ville" type="text" class="mt-1 block w-full" v-model="generalForm.ville" />
                            </div>
                            <div>
                                <InputLabel for="province" value="Province / État" />
                                <TextInput id="province" type="text" class="mt-1 block w-full" v-model="generalForm.province" />
                            </div>
                            <div>
                                <InputLabel for="pays" value="Pays" />
                                <TextInput id="pays" type="text" class="mt-1 block w-full" v-model="generalForm.pays" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end pt-6">
                            <PrimaryButton :class="{ 'opacity-25': generalForm.processing }" :disabled="generalForm.processing">
                                Enregistrer
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Paramètres Financiers -->
                <div v-show="activeTab === 'financial'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-6 border-b pb-4">Paramètres financiers</h3>
                    
                    <form @submit.prevent="submitFinancial" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <InputLabel for="default_currency" value="Devise par défaut" />
                                <TextInput id="default_currency" type="text" class="mt-1 block w-full" v-model="financialForm.default_currency" placeholder="Ex: USD" required />
                                <p class="text-xs text-secondary-500 mt-1">Sera utilisée par défaut pour les paiements et rapports.</p>
                            </div>
                            <div>
                                <InputLabel for="allowed_currencies" value="Devises autorisées (séparées par une virgule)" />
                                <TextInput id="allowed_currencies" type="text" class="mt-1 block w-full" v-model="financialForm.allowed_currencies" placeholder="Ex: USD, CDF, EUR" required />
                            </div>
                            
                            <div class="pt-4 md:col-span-2 border-t border-secondary-100">
                                <h4 class="text-sm font-semibold text-secondary-800 mb-4">Format d'affichage des montants</h4>
                            </div>

                            <div>
                                <InputLabel for="decimal_places" value="Nombre de décimales" />
                                <select id="decimal_places" v-model="financialForm.decimal_places" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm">
                                    <option :value="0">0 (ex: 1250)</option>
                                    <option :value="1">1 (ex: 1250.0)</option>
                                    <option :value="2">2 (ex: 1250.00)</option>
                                    <option :value="3">3 (ex: 1250.000)</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel for="symbol_position" value="Position du symbole monétaire" />
                                <select id="symbol_position" v-model="financialForm.symbol_position" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm">
                                    <option value="before">Avant le montant (ex: $ 1250)</option>
                                    <option value="after">Après le montant (ex: 1250 $)</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-end pt-6">
                            <PrimaryButton :class="{ 'opacity-25': financialForm.processing }" :disabled="financialForm.processing">
                                Enregistrer
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Fiscalité -->
                <div v-show="activeTab === 'fiscal'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-6 border-b pb-4">Fiscalité & Taxes</h3>
                    
                    <form @submit.prevent="submitFiscal" class="space-y-6">
                        
                        <div class="block mb-6 p-4 bg-secondary-50 rounded-lg">
                            <label class="flex items-center">
                                <Checkbox name="tva_enabled" v-model:checked="fiscalForm.tva_enabled" />
                                <span class="ml-2 text-sm font-medium text-secondary-900">Activer l'application des taxes sur les factures</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" v-if="fiscalForm.tva_enabled">
                            <div>
                                <InputLabel for="tax_name" value="Nom de la taxe (ex: TVA, VAT, GST)" />
                                <TextInput id="tax_name" type="text" class="mt-1 block w-full" v-model="fiscalForm.tax_name" />
                            </div>
                            <div>
                                <InputLabel for="tva_rate" value="Taux de la taxe (%)" />
                                <TextInput id="tva_rate" type="number" step="0.01" class="mt-1 block w-full" v-model="fiscalForm.tva_rate" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end pt-6">
                            <PrimaryButton :class="{ 'opacity-25': fiscalForm.processing }" :disabled="fiscalForm.processing">
                                Enregistrer
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Documents -->
                <div v-show="activeTab === 'document'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-6 border-b pb-4">Paramètres des documents</h3>
                    <p class="text-sm text-secondary-600 mb-6">Personnalisez les textes qui apparaîtront sur les factures, reçus et devis générés par le système.</p>
                    
                    <form @submit.prevent="submitDocument" class="space-y-6">
                        <div>
                            <InputLabel for="thank_you_message" value="Message de remerciement (affiché en bas des factures)" />
                            <textarea id="thank_you_message" v-model="documentForm.thank_you_message" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm"></textarea>
                        </div>
                        
                        <div>
                            <InputLabel for="bank_info" value="Informations bancaires (pour paiements par virement)" />
                            <textarea id="bank_info" v-model="documentForm.bank_info" rows="3" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm" placeholder="Nom de la banque, IBAN, Swift..."></textarea>
                        </div>

                        <div>
                            <InputLabel for="legal_mentions" value="Mentions légales (TVA, Numéro d'entreprise, etc.)" />
                            <textarea id="legal_mentions" v-model="documentForm.legal_mentions" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm"></textarea>
                        </div>

                        <div>
                            <InputLabel for="footer_text" value="Pied de page global (ex: Slogan de l'hôpital)" />
                            <textarea id="footer_text" v-model="documentForm.footer_text" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm"></textarea>
                        </div>

                        <div class="flex items-center justify-end pt-6">
                            <PrimaryButton :class="{ 'opacity-25': documentForm.processing }" :disabled="documentForm.processing">
                                Enregistrer
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Notifications & Securité (Placeholders) -->
                <div v-show="activeTab === 'notifications' || activeTab === 'security'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-12 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-secondary-100 mb-4">
                        <svg class="h-6 w-6 text-secondary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-secondary-900 mb-2">Bientôt disponible</h3>
                    <p class="text-secondary-500 text-sm">Les paramètres de cette section sont en cours de développement et seront disponibles dans une prochaine mise à jour.</p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
