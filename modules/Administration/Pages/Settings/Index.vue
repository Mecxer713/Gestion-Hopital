<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Champ from '@/Components/Champ.vue';
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Checkbox from '@/Components/Checkbox.vue';

const props = defineProps({
    settings: { type: Object, required: true }
});

const activeTab = ref('general');

const tabs = [
    { id: 'general',   icon: '🏥', name: 'Informations générales' },
    { id: 'logo',      icon: '🖼️', name: 'Logo & identité' },
    { id: 'legal',     icon: '⚖️', name: 'Informations légales' },
    { id: 'fiscal',    icon: '🧾', name: 'Fiscalité' },
    { id: 'financial', icon: '💰', name: 'Paramètres financiers' },
    { id: 'bank',      icon: '🏦', name: 'Coordonnées bancaires' },
    { id: 'document',  icon: '🖨️', name: 'Documents' },
];

// ── General ───────────────────────────────────────────────────────────────────
const generalForm = useForm({
    nom_firme:   props.settings.general.nom_firme   || '',
    slogan:      props.settings.general.slogan      || '',
    adresse:     props.settings.general.adresse     || '',
    ville:       props.settings.general.ville       || '',
    code_postal: props.settings.general.code_postal || '',
    province:    props.settings.general.province    || '',
    pays:        props.settings.general.pays        || '',
    telephone:   props.settings.general.telephone   || '',
    telephone2:  props.settings.general.telephone2  || '',
    email:       props.settings.general.email       || '',
    site_web:    props.settings.general.site_web    || '',
    description: props.settings.general.description || '',
});

const submitGeneral = () => generalForm.post(route('settings.general.update'), { preserveScroll: true });

// ── Logo ──────────────────────────────────────────────────────────────────────
const logoPreview = ref(props.settings.general.logo_url || null);
const logoFile    = ref(null);
const logoUploading = ref(false);

const onLogoSelected = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    logoFile.value = file;
    logoPreview.value = URL.createObjectURL(file);
};

const uploadLogo = () => {
    if (!logoFile.value) return;
    const form = new FormData();
    form.append('logo', logoFile.value);
    logoUploading.value = true;
    router.post(route('settings.logo.upload'), form, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => { logoUploading.value = false; },
    });
};

const deleteLogo = () => {
    if (!confirm('Supprimer le logo et revenir au logo par défaut ?')) return;
    router.delete(route('settings.logo.delete'), { preserveScroll: true });
};

// ── Legal ─────────────────────────────────────────────────────────────────────
const legalForm = useForm({
    rccm:               props.settings.legal.rccm               || '',
    num_autorisation:   props.settings.legal.num_autorisation   || '',
    num_identification: props.settings.legal.num_identification || '',
    registre_commerce:  props.settings.legal.registre_commerce  || '',
    autorite_tutelle:   props.settings.legal.autorite_tutelle   || '',
});

const submitLegal = () => legalForm.post(route('settings.legal.update'), { preserveScroll: true });

// ── Fiscal ────────────────────────────────────────────────────────────────────
const fiscalForm = useForm({
    tva_enabled:   props.settings.fiscal.tva_enabled   || false,
    tva_rate:      props.settings.fiscal.tva_rate      || 16,
    tax_name:      props.settings.fiscal.tax_name      || 'TVA',
    nif:           props.settings.fiscal.nif           || '',
    num_tva:       props.settings.fiscal.num_tva       || '',
    regime_fiscal: props.settings.fiscal.regime_fiscal || '',
    groupe_defaut: props.settings.fiscal.groupe_defaut || 'A',
    groupes_taxe:  props.settings.fiscal.groupes_taxe  || [],
});

const submitFiscal = () => fiscalForm.post(route('settings.fiscal.update'), { preserveScroll: true });

// ── Financial ─────────────────────────────────────────────────────────────────
const financialForm = useForm({
    default_currency:   props.settings.financial.default_currency  || 'USD',
    allowed_currencies: props.settings.financial.allowed_currencies?.join(', ') || 'USD, CDF, EUR',
    decimal_places:     props.settings.financial.decimal_places    || 2,
    symbol_position:    props.settings.financial.symbol_position   || 'before',
});

const submitFinancial = () => {
    const currenciesArray = financialForm.allowed_currencies.split(',').map(s => s.trim()).filter(s => s);
    const formToSubmit = useForm({ ...financialForm.data(), allowed_currencies: currenciesArray });
    formToSubmit.post(route('settings.financial.update'), { preserveScroll: true });
};

// ── Bank ──────────────────────────────────────────────────────────────────────
const bankForm = useForm({
    nom_banque:   props.settings.bank.nom_banque   || '',
    titulaire:    props.settings.bank.titulaire    || '',
    num_compte:   props.settings.bank.num_compte   || '',
    iban:         props.settings.bank.iban         || '',
    swift_bic:    props.settings.bank.swift_bic    || '',
    mobile_money: props.settings.bank.mobile_money || '',
});

const submitBank = () => bankForm.post(route('settings.bank.update'), { preserveScroll: true });

// ── Document ──────────────────────────────────────────────────────────────────
const documentForm = useForm({
    footer_text:       props.settings.document.footer_text       || '',
    legal_mentions:    props.settings.document.legal_mentions    || '',
    thank_you_message: props.settings.document.thank_you_message || '',
    bank_info:         props.settings.document.bank_info         || '',
    terms:             props.settings.document.terms             || '',
});

const submitDocument = () => documentForm.post(route('settings.document.update'), { preserveScroll: true });
</script>

<template>
    <Head title="Paramètres de l'Hôpital" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Paramètres de l'Hôpital</h2>
        </template>

        <div class="max-w-7xl mx-auto flex flex-col md:flex-row gap-6">

            <!-- Sidebar Navigation -->
            <div class="w-full md:w-64 flex-shrink-0">
                <nav class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-2 space-y-0.5">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        @click="activeTab = tab.id"
                        class="w-full flex items-center gap-2 px-4 py-3 text-sm font-medium rounded-xl transition-all duration-150"
                        :class="activeTab === tab.id
                            ? 'bg-primary-50 text-primary-700 shadow-sm'
                            : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900'"
                    >
                        <span>{{ tab.icon }}</span>
                        <span>{{ tab.name }}</span>
                        <span v-if="activeTab === tab.id" class="ml-auto w-1.5 h-1.5 rounded-full bg-primary-500"></span>
                    </button>
                </nav>
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0">

                <!-- ── Informations Générales ── -->
                <div v-show="activeTab === 'general'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Informations générales</h3>
                    <p class="text-sm text-secondary-500 mb-6">Nom, coordonnées et identité de l'établissement.</p>

                    <!-- Success -->
                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <form @submit.prevent="submitGeneral" class="space-y-6">
                        <!-- Identité -->
                        <div>
                            <h4 class="text-sm font-semibold text-secondary-700 uppercase tracking-wide mb-4 pb-2 border-b border-secondary-100">Identité</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <InputLabel for="nom_firme" value="Nom de l'hôpital *" />
                                    <TextInput id="nom_firme" type="text" class="mt-1 block w-full" v-model="generalForm.nom_firme" required />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="slogan" value="Slogan (optionnel)" />
                                    <TextInput id="slogan" type="text" class="mt-1 block w-full" v-model="generalForm.slogan" placeholder="Ex: Votre santé, notre priorité" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="description" value="Description" />
                                    <textarea id="description" v-model="generalForm.description" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm text-sm"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Adresse -->
                        <div>
                            <h4 class="text-sm font-semibold text-secondary-700 uppercase tracking-wide mb-4 pb-2 border-b border-secondary-100">Adresse</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <InputLabel for="adresse" value="Adresse complète" />
                                    <TextInput id="adresse" type="text" class="mt-1 block w-full" v-model="generalForm.adresse" />
                                </div>
                                <div>
                                    <InputLabel for="ville" value="Ville" />
                                    <TextInput id="ville" type="text" class="mt-1 block w-full" v-model="generalForm.ville" />
                                </div>
                                <div>
                                    <InputLabel for="code_postal" value="Code postal" />
                                    <TextInput id="code_postal" type="text" class="mt-1 block w-full" v-model="generalForm.code_postal" />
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
                        </div>

                        <!-- Contact -->
                        <div>
                            <h4 class="text-sm font-semibold text-secondary-700 uppercase tracking-wide mb-4 pb-2 border-b border-secondary-100">Contact</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <InputLabel for="telephone" value="Téléphone principal" />
                                    <TextInput id="telephone" type="text" class="mt-1 block w-full" v-model="generalForm.telephone" />
                                </div>
                                <div>
                                    <InputLabel for="telephone2" value="Téléphone secondaire" />
                                    <TextInput id="telephone2" type="text" class="mt-1 block w-full" v-model="generalForm.telephone2" />
                                </div>
                                <div>
                                    <InputLabel for="email" value="Adresse e-mail" />
                                    <TextInput id="email" type="email" class="mt-1 block w-full" v-model="generalForm.email" />
                                </div>
                                <div>
                                    <InputLabel for="site_web" value="Site web" />
                                    <TextInput id="site_web" type="text" class="mt-1 block w-full" v-model="generalForm.site_web" placeholder="https://" />
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton :disabled="generalForm.processing">
                                {{ generalForm.processing ? 'Enregistrement...' : 'Enregistrer' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- ── Logo & Identité visuelle ── -->
                <div v-show="activeTab === 'logo'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Logo & Identité visuelle</h3>
                    <p class="text-sm text-secondary-500 mb-6">Le logo sera utilisé sur les factures, reçus, rapports et tous les documents imprimés.</p>

                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <!-- Prévisualisation -->
                    <div class="flex flex-col items-center gap-6 py-6">
                        <div class="w-40 h-40 rounded-2xl border-2 border-dashed border-secondary-200 flex items-center justify-center overflow-hidden bg-secondary-50">
                            <img v-if="logoPreview" :src="logoPreview" alt="Logo" class="w-full h-full object-contain p-2" />
                            <div v-else class="text-center text-secondary-400">
                                <svg class="w-12 h-12 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <p class="text-xs">Aucun logo</p>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3 w-full max-w-sm">
                            <!-- Upload -->
                            <label class="flex-1 cursor-pointer">
                                <input type="file" class="hidden" accept="image/*" @change="onLogoSelected" />
                                <span class="flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg transition-colors w-full">
                                    📁 Choisir un logo
                                </span>
                            </label>
                            <button v-if="logoFile" @click="uploadLogo" :disabled="logoUploading"
                                class="flex-1 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors disabled:opacity-50">
                                {{ logoUploading ? '⏳ Upload...' : '✅ Enregistrer' }}
                            </button>
                        </div>

                        <button v-if="settings.general.logo_url" @click="deleteLogo"
                            class="text-sm text-red-500 hover:text-red-700 underline transition-colors">
                            🗑️ Supprimer le logo et utiliser le logo par défaut
                        </button>

                        <p class="text-xs text-secondary-400 text-center">Formats acceptés : JPEG, PNG, GIF, SVG, WebP – Max 2 Mo</p>
                    </div>
                </div>

                <!-- ── Informations Légales ── -->
                <div v-show="activeTab === 'legal'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Informations légales</h3>
                    <p class="text-sm text-secondary-500 mb-6">Ces informations apparaissent sur les documents officiels et les factures.</p>

                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <form @submit.prevent="submitLegal" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <InputLabel for="rccm" value="RCCM" />
                                <TextInput id="rccm" type="text" class="mt-1 block w-full" v-model="legalForm.rccm" placeholder="Ex: CD/LSH/RCCM/123-B" />
                                <p class="text-xs text-secondary-400 mt-1">Registre du Commerce et du Crédit Mobilier</p>
                            </div>
                            <div>
                                <InputLabel for="num_autorisation" value="N° d'autorisation d'exploitation" />
                                <TextInput id="num_autorisation" type="text" class="mt-1 block w-full" v-model="legalForm.num_autorisation" />
                            </div>
                            <div>
                                <InputLabel for="num_identification" value="N° d'identification de l'établissement de santé" />
                                <TextInput id="num_identification" type="text" class="mt-1 block w-full" v-model="legalForm.num_identification" />
                            </div>
                            <div>
                                <InputLabel for="registre_commerce" value="Registre de commerce" />
                                <TextInput id="registre_commerce" type="text" class="mt-1 block w-full" v-model="legalForm.registre_commerce" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="autorite_tutelle" value="Autorité de tutelle (optionnel)" />
                                <TextInput id="autorite_tutelle" type="text" class="mt-1 block w-full" v-model="legalForm.autorite_tutelle" placeholder="Ex: Ministère de la Santé" />
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton :disabled="legalForm.processing">
                                {{ legalForm.processing ? 'Enregistrement...' : 'Enregistrer' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- ── Fiscalité ── -->
                <div v-show="activeTab === 'fiscal'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Fiscalité & Taxes</h3>
                    <p class="text-sm text-secondary-500 mb-6">Numéros fiscaux et paramètres de TVA applicables à vos documents.</p>

                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <form @submit.prevent="submitFiscal" class="space-y-6">
                        <!-- Identifiants fiscaux -->
                        <div>
                            <h4 class="text-sm font-semibold text-secondary-700 uppercase tracking-wide mb-4 pb-2 border-b border-secondary-100">Identifiants fiscaux</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <InputLabel for="nif" value="NIF (Numéro d'Identification Fiscale)" />
                                    <TextInput id="nif" type="text" class="mt-1 block w-full" v-model="fiscalForm.nif" placeholder="Ex: A0905435T" />
                                    <p class="text-xs text-secondary-400 mt-1">Utilisé pour la facturation électronique (KongoFiscal)</p>
                                </div>
                                <div>
                                    <InputLabel for="num_tva" value="Numéro de TVA" />
                                    <TextInput id="num_tva" type="text" class="mt-1 block w-full" v-model="fiscalForm.num_tva" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="regime_fiscal" value="Régime fiscal (optionnel)" />
                                    <TextInput id="regime_fiscal" type="text" class="mt-1 block w-full" v-model="fiscalForm.regime_fiscal" placeholder="Ex: Régime du réel" />
                                </div>
                            </div>
                        </div>

                        <!-- Paramètres TVA -->
                        <div>
                            <h4 class="text-sm font-semibold text-secondary-700 uppercase tracking-wide mb-4 pb-2 border-b border-secondary-100">Paramètres de taxe</h4>
                            <div class="mb-5 p-4 bg-secondary-50 rounded-lg">
                                <label class="flex items-center cursor-pointer">
                                    <Checkbox name="tva_enabled" v-model:checked="fiscalForm.tva_enabled" />
                                    <span class="ml-2 text-sm font-medium text-secondary-900">Activer l'application des taxes sur les factures</span>
                                </label>
                            </div>

                            <div v-if="fiscalForm.tva_enabled" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <InputLabel for="tax_name" value="Nom de la taxe" />
                                    <TextInput id="tax_name" type="text" class="mt-1 block w-full" v-model="fiscalForm.tax_name" placeholder="TVA, VAT, GST..." />
                                </div>
                                <div>
                                    <InputLabel for="tva_rate" value="Taux de la taxe (%)" />
                                    <TextInput id="tva_rate" type="number" step="0.01" class="mt-1 block w-full" v-model="fiscalForm.tva_rate" />
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-sm font-semibold text-secondary-700 uppercase tracking-wide mb-4 pb-2 border-b border-secondary-100">Groupes de taxe de la facture normalisée</h4>
                            <p class="mb-4 text-sm text-secondary-500">Le groupe habituel s'applique à toutes les prestations, avec le taux ci-dessus. Ajoutez un groupe pour les prestations taxées autrement, puis choisissez-le dans la page Tarifs. Confirmez les lettres avec la DGI ou KongoFiscal.</p>
                            <Champ id="groupe_defaut" v-model="fiscalForm.groupe_defaut" class="mb-4 max-w-xs" label="Groupe habituel" maxlength="2" :error="fiscalForm.errors.groupe_defaut" />
                            <div v-for="(g, i) in fiscalForm.groupes_taxe" :key="i" class="mb-3 grid items-start gap-3 sm:grid-cols-6">
                                <Champ :id="`groupe-code-${i}`" v-model="g.code" label="Groupe" maxlength="2" required :error="fiscalForm.errors[`groupes_taxe.${i}.code`]" />
                                <Champ :id="`groupe-libelle-${i}`" v-model="g.libelle" class="sm:col-span-3" label="Description" />
                                <Champ :id="`groupe-taux-${i}`" v-model="g.taux" type="number" min="0" max="100" step="0.01" label="Taux (%)" required :error="fiscalForm.errors[`groupes_taxe.${i}.taux`]" />
                                <button type="button" class="text-sm text-danger-600 hover:underline sm:mt-10" @click="fiscalForm.groupes_taxe.splice(i, 1)">Retirer</button>
                            </div>
                            <button type="button" class="text-sm font-medium text-primary-600 hover:underline" @click="fiscalForm.groupes_taxe.push({ code: '', libelle: '', taux: 0 })">Ajouter un groupe</button>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton :disabled="fiscalForm.processing">
                                {{ fiscalForm.processing ? 'Enregistrement...' : 'Enregistrer' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- ── Paramètres Financiers ── -->
                <div v-show="activeTab === 'financial'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Paramètres financiers</h3>
                    <p class="text-sm text-secondary-500 mb-6">Devises acceptées et format d'affichage des montants.</p>

                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <form @submit.prevent="submitFinancial" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <InputLabel for="default_currency" value="Devise par défaut" />
                                <TextInput id="default_currency" type="text" class="mt-1 block w-full" v-model="financialForm.default_currency" placeholder="USD" required />
                                <p class="text-xs text-secondary-400 mt-1">Utilisée par défaut pour les paiements et rapports.</p>
                            </div>
                            <div>
                                <InputLabel for="allowed_currencies" value="Devises autorisées (séparées par virgule)" />
                                <TextInput id="allowed_currencies" type="text" class="mt-1 block w-full" v-model="financialForm.allowed_currencies" placeholder="USD, CDF, EUR" required />
                            </div>
                            <div>
                                <InputLabel for="decimal_places" value="Nombre de décimales" />
                                <select id="decimal_places" v-model="financialForm.decimal_places" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm">
                                    <option :value="0">0 — ex: 1 250</option>
                                    <option :value="1">1 — ex: 1 250.0</option>
                                    <option :value="2">2 — ex: 1 250.00</option>
                                    <option :value="3">3 — ex: 1 250.000</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel for="symbol_position" value="Position du symbole monétaire" />
                                <select id="symbol_position" v-model="financialForm.symbol_position" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm">
                                    <option value="before">Avant — $ 1 250</option>
                                    <option value="after">Après — 1 250 $</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton :disabled="financialForm.processing">
                                {{ financialForm.processing ? 'Enregistrement...' : 'Enregistrer' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- ── Coordonnées Bancaires ── -->
                <div v-show="activeTab === 'bank'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Coordonnées bancaires</h3>
                    <p class="text-sm text-secondary-500 mb-6">Ces informations peuvent être affichées automatiquement sur les factures pour les paiements par virement.</p>

                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <form @submit.prevent="submitBank" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <InputLabel for="nom_banque" value="Nom de la banque" />
                                <TextInput id="nom_banque" type="text" class="mt-1 block w-full" v-model="bankForm.nom_banque" placeholder="Ex: Rawbank, Equity Bank..." />
                            </div>
                            <div>
                                <InputLabel for="titulaire" value="Titulaire du compte" />
                                <TextInput id="titulaire" type="text" class="mt-1 block w-full" v-model="bankForm.titulaire" />
                            </div>
                            <div>
                                <InputLabel for="num_compte" value="Numéro de compte" />
                                <TextInput id="num_compte" type="text" class="mt-1 block w-full" v-model="bankForm.num_compte" />
                            </div>
                            <div>
                                <InputLabel for="iban" value="IBAN" />
                                <TextInput id="iban" type="text" class="mt-1 block w-full" v-model="bankForm.iban" />
                            </div>
                            <div>
                                <InputLabel for="swift_bic" value="Code SWIFT / BIC" />
                                <TextInput id="swift_bic" type="text" class="mt-1 block w-full" v-model="bankForm.swift_bic" />
                            </div>
                            <div>
                                <InputLabel for="mobile_money" value="Mobile Money (optionnel)" />
                                <TextInput id="mobile_money" type="text" class="mt-1 block w-full" v-model="bankForm.mobile_money" placeholder="Ex: M-PESA +243 99 000 0000" />
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton :disabled="bankForm.processing">
                                {{ bankForm.processing ? 'Enregistrement...' : 'Enregistrer' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- ── Documents ── -->
                <div v-show="activeTab === 'document'" class="bg-white rounded-2xl shadow-soft-sm border border-secondary-200 p-6 md:p-8">
                    <h3 class="text-xl font-bold text-secondary-900 mb-1">Paramètres des documents</h3>
                    <p class="text-sm text-secondary-500 mb-6">Personnalisez les textes qui apparaissent sur les factures, reçus et devis générés par le système.</p>

                    <div v-if="$page.props.flash?.success" class="mb-6 p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                        ✅ {{ $page.props.flash.success }}
                    </div>

                    <form @submit.prevent="submitDocument" class="space-y-5">
                        <div>
                            <InputLabel for="thank_you_message" value="Message de remerciement (bas des factures)" />
                            <textarea id="thank_you_message" v-model="documentForm.thank_you_message" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm text-sm"></textarea>
                        </div>
                        <div>
                            <InputLabel for="legal_mentions" value="Mentions légales" />
                            <textarea id="legal_mentions" v-model="documentForm.legal_mentions" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm text-sm"></textarea>
                        </div>
                        <div>
                            <InputLabel for="bank_info" value="Informations bancaires pour virement (texte libre)" />
                            <textarea id="bank_info" v-model="documentForm.bank_info" rows="3" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm text-sm" placeholder="Banque, IBAN, Swift..."></textarea>
                        </div>
                        <div>
                            <InputLabel for="footer_text" value="Pied de page global" />
                            <textarea id="footer_text" v-model="documentForm.footer_text" rows="2" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm text-sm"></textarea>
                        </div>
                        <div>
                            <InputLabel for="terms" value="Conditions générales" />
                            <textarea id="terms" v-model="documentForm.terms" rows="3" class="mt-1 block w-full border-secondary-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm text-sm"></textarea>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton :disabled="documentForm.processing">
                                {{ documentForm.processing ? 'Enregistrement...' : 'Enregistrer' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
