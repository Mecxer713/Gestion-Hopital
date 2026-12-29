<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Building2, X, ShieldCheck, ShieldAlert, ShieldOff, KeyRound, Calendar, Users, UserCheck, Plus, Mail, MapPin, Phone } from 'lucide-vue-next';

const props = defineProps({
    hospitals: Object,
    outils: Object,
});

const form = useForm({
    license_status: 'active',
    expires_at: '',
    max_users: 10,
    max_patients: 1000,
});

const selectedHospital = ref(null);
const showModal = ref(false);
const showCreateModal = ref(false);

const createForm = useForm({
    nom_firme: '',
    adresse: '',
    telephone: '',
    email: '',
});

const columns = [
    { key: 'nom_firme', label: 'Hôpital' },
    { key: 'adresse', label: 'Adresse' },
    { key: 'license_status', label: 'Statut Licence' },
    { key: 'license_expires_at', label: 'Expiration' },
];

const licenseStatusConfig = {
    active:    { label: 'Actif',      bg: 'bg-emerald-50 text-emerald-700 border border-emerald-200', icon: ShieldCheck },
    suspended: { label: 'Suspendu',   bg: 'bg-amber-50 text-amber-700 border border-amber-200',       icon: ShieldAlert },
    expired:   { label: 'Expiré',     bg: 'bg-danger-50 text-danger-700 border border-danger-200',    icon: ShieldOff },
    none:      { label: 'Non licencié', bg: 'bg-secondary-50 text-secondary-600 border border-secondary-200', icon: ShieldOff },
};

const getLicenseConfig = (item) => {
    if (!item.active_license) return licenseStatusConfig.none;
    return licenseStatusConfig[item.active_license.status] || licenseStatusConfig.none;
};

const openLicenseModal = (hospital) => {
    selectedHospital.value = hospital;
    form.license_status = hospital.active_license?.status || 'active';
    form.expires_at = hospital.active_license?.expires_at
        ? hospital.active_license.expires_at.split('T')[0]
        : '';
    form.max_users    = hospital.active_license?.max_users    || 10;
    form.max_patients = hospital.active_license?.max_patients || 1000;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    selectedHospital.value = null;
};

const updateLicense = () => {
    form.post(route('platform.hospitals.license', selectedHospital.value.id), {
        onSuccess: () => closeModal(),
    });
};

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    showCreateModal.value = true;
};

const closeCreateModal = () => {
    showCreateModal.value = false;
};

const submitCreate = () => {
    createForm.post(route('platform.hospitals.store'), {
        onSuccess: () => closeCreateModal(),
    });
};

// Close on ESC
const handleKeydown = (e) => { if (e.key === 'Escape') closeModal(); };
onMounted(() => document.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <Head title="Gestion des Hôpitaux" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between w-full">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary-100">
                        <Building2 class="w-5 h-5 text-primary-600" />
                    </div>
                    <div>
                        <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Plateforme SaaS — Hôpitaux</h2>
                        <p class="text-sm text-secondary-400 mt-0.5">Gestion des tenants et licences</p>
                    </div>
                </div>
                <button
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-primary-600 to-primary-700 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all"
                >
                    <Plus class="w-4 h-4" />
                    Nouvel Hôpital
                </button>
            </div>
        </template>

        <div class="max-w-7xl mx-auto">
            <DataTable
                :columns="columns"
                :outils="outils"
                :data="hospitals"
                :actions="true"
                :sortable="true"
            >
                <template #col-nom_firme="{ item }">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 h-9 w-9 rounded-xl bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center text-primary-700 font-bold text-sm">
                            {{ item.nom_firme?.charAt(0)?.toUpperCase() }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-secondary-900">{{ item.nom_firme }}</p>
                            <p v-if="item.email" class="text-xs text-secondary-400">{{ item.email }}</p>
                        </div>
                    </div>
                </template>

                <template #col-license_status="{ item }">
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold"
                        :class="getLicenseConfig(item).bg"
                    >
                        <component :is="getLicenseConfig(item).icon" class="w-3.5 h-3.5" />
                        {{ item.active_license ? item.active_license.status : 'Non licencié' }}
                    </span>
                </template>

                <template #col-license_expires_at="{ item }">
                    <span class="text-sm text-secondary-600">
                        {{ item.active_license?.expires_at
                            ? new Date(item.active_license.expires_at).toLocaleDateString('fr-FR')
                            : '—' }}
                    </span>
                </template>

                <template #actions="{ item }">
                    <button
                        @click="openLicenseModal(item)"
                        title="Gérer la Licence"
                        class="inline-flex items-center justify-center p-2 rounded-lg text-primary-600 bg-primary-50 hover:bg-primary-100 hover:text-primary-700 transition-colors"
                    >
                        <KeyRound class="w-4 h-4" />
                    </button>
                </template>
            </DataTable>
        </div>

        <!-- Modal de gestion de licence -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-secondary-900/50 backdrop-blur-sm"
                    @click="closeModal"
                ></div>

                <!-- Modal panel -->
                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div v-if="showModal" class="relative bg-white rounded-2xl shadow-soft-lg w-full max-w-md overflow-hidden">
                        <!-- Modal Header -->
                        <div class="flex items-start justify-between px-6 py-5 border-b border-secondary-100 bg-gradient-to-br from-primary-50 to-white">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 rounded-xl bg-primary-100 flex items-center justify-center">
                                    <KeyRound class="w-5 h-5 text-primary-600" />
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-secondary-900">Gérer la Licence</h3>
                                    <p class="text-xs text-secondary-400 mt-0.5">{{ selectedHospital?.nom_firme }}</p>
                                </div>
                            </div>
                            <button
                                @click="closeModal"
                                class="h-8 w-8 rounded-lg flex items-center justify-center text-secondary-400 hover:text-secondary-600 hover:bg-secondary-100 transition-colors"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Modal Body -->
                        <form @submit.prevent="updateLicense" class="p-6 space-y-5">
                            <!-- Statut -->
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2">Statut de la licence</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <label
                                        v-for="opt in [{value: 'active', label: 'Actif', color: 'emerald'}, {value: 'suspended', label: 'Suspendu', color: 'amber'}, {value: 'expired', label: 'Expiré', color: 'rose'}]"
                                        :key="opt.value"
                                        class="relative flex items-center justify-center px-3 py-2.5 rounded-xl border-2 cursor-pointer transition-all text-sm font-semibold"
                                        :class="form.license_status === opt.value
                                            ? (opt.color === 'emerald' ? 'border-emerald-400 bg-emerald-50 text-emerald-700' : opt.color === 'amber' ? 'border-amber-400 bg-amber-50 text-amber-700' : 'border-danger-400 bg-danger-50 text-danger-700')
                                            : 'border-secondary-200 text-secondary-500 hover:border-secondary-300 hover:bg-secondary-50'"
                                    >
                                        <input
                                            type="radio"
                                            :value="opt.value"
                                            v-model="form.license_status"
                                            class="sr-only"
                                        />
                                        {{ opt.label }}
                                    </label>
                                </div>
                            </div>

                            <!-- Date d'expiration -->
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2 flex items-center gap-1.5">
                                    <Calendar class="w-4 h-4 text-secondary-400" />
                                    Date d'expiration
                                </label>
                                <input
                                    type="date"
                                    v-model="form.expires_at"
                                    class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm text-secondary-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                    required
                                />
                            </div>

                            <!-- Quotas -->
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2 flex items-center gap-1.5">
                                    <Users class="w-4 h-4 text-secondary-400" />
                                    Quotas autorisés
                                </label>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="text-xs text-secondary-500 mb-1 block">Utilisateurs max.</label>
                                        <input
                                            type="number"
                                            v-model="form.max_users"
                                            min="1"
                                            class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                            required
                                        />
                                    </div>
                                    <div>
                                        <label class="text-xs text-secondary-500 mb-1 block">Patients max.</label>
                                        <input
                                            type="number"
                                            v-model="form.max_patients"
                                            min="1"
                                            class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                            required
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center justify-end gap-3 pt-2 border-t border-secondary-100">
                                <button
                                    type="button"
                                    @click="closeModal"
                                    class="px-4 py-2.5 rounded-xl border border-secondary-200 text-sm font-semibold text-secondary-600 hover:bg-secondary-50 transition-colors"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-primary-600 to-primary-700 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:transform-none"
                                >
                                    <ShieldCheck class="w-4 h-4" />
                                    {{ form.processing ? 'Enregistrement...' : 'Enregistrer' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </Transition>
            </div>
        </Transition>

        <!-- Modal Création d'Hôpital -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-secondary-900/50 backdrop-blur-sm"
                    @click="closeCreateModal"
                ></div>

                <!-- Modal panel -->
                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div v-if="showCreateModal" class="relative bg-white rounded-2xl shadow-soft-lg w-full max-w-md overflow-hidden">
                        <!-- Modal Header -->
                        <div class="flex items-start justify-between px-6 py-5 border-b border-secondary-100 bg-gradient-to-br from-primary-50 to-white">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 rounded-xl bg-primary-100 flex items-center justify-center">
                                    <Building2 class="w-5 h-5 text-primary-600" />
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-secondary-900">Nouvel Hôpital</h3>
                                    <p class="text-xs text-secondary-400 mt-0.5">Créer un nouveau locataire (tenant)</p>
                                </div>
                            </div>
                            <button
                                @click="closeCreateModal"
                                class="h-8 w-8 rounded-lg flex items-center justify-center text-secondary-400 hover:text-secondary-600 hover:bg-secondary-100 transition-colors"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Modal Body -->
                        <form @submit.prevent="submitCreate" class="p-6 space-y-5">
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2">Nom de l'hôpital *</label>
                                <input
                                    type="text"
                                    v-model="createForm.nom_firme"
                                    class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                    required
                                    placeholder="Ex: Hôpital Général"
                                />
                                <p v-if="createForm.errors.nom_firme" class="mt-1 text-xs text-danger-500">{{ createForm.errors.nom_firme }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2 flex items-center gap-1.5">
                                    <Mail class="w-4 h-4 text-secondary-400" /> Email
                                </label>
                                <input
                                    type="email"
                                    v-model="createForm.email"
                                    class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                    placeholder="contact@hopital.com"
                                />
                                <p v-if="createForm.errors.email" class="mt-1 text-xs text-danger-500">{{ createForm.errors.email }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2 flex items-center gap-1.5">
                                    <Phone class="w-4 h-4 text-secondary-400" /> Téléphone
                                </label>
                                <input
                                    type="text"
                                    v-model="createForm.telephone"
                                    class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                    placeholder="+243..."
                                />
                                <p v-if="createForm.errors.telephone" class="mt-1 text-xs text-danger-500">{{ createForm.errors.telephone }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-secondary-700 mb-2 flex items-center gap-1.5">
                                    <MapPin class="w-4 h-4 text-secondary-400" /> Adresse
                                </label>
                                <input
                                    type="text"
                                    v-model="createForm.adresse"
                                    class="block w-full rounded-xl border-secondary-300 bg-secondary-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                    placeholder="Adresse complète"
                                />
                                <p v-if="createForm.errors.adresse" class="mt-1 text-xs text-danger-500">{{ createForm.errors.adresse }}</p>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center justify-end gap-3 pt-2 border-t border-secondary-100">
                                <button
                                    type="button"
                                    @click="closeCreateModal"
                                    class="px-4 py-2.5 rounded-xl border border-secondary-200 text-sm font-semibold text-secondary-600 hover:bg-secondary-50 transition-colors"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    :disabled="createForm.processing"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-primary-600 to-primary-700 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:transform-none"
                                >
                                    <Building2 class="w-4 h-4" />
                                    {{ createForm.processing ? 'Création...' : 'Créer l\'hôpital' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </Transition>
            </div>
        </Transition>
    </AuthenticatedLayout>
</template>
