<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    hospitals: Object,
});

const form = useForm({
    license_status: 'active',
    expires_at: '',
    max_users: 10,
    max_patients: 1000,
});

const selectedHospital = ref(null);
const showModal = ref(false);

const columns = [
    { key: 'nom_firme', label: 'Hôpital' },
    { key: 'adresse', label: 'Adresse' },
    { key: 'license_status', label: 'Statut Licence' },
    { key: 'license_expires_at', label: 'Expiration' },
];

const openLicenseModal = (hospital) => {
    selectedHospital.value = hospital;
    form.license_status = hospital.active_license ? hospital.active_license.status : 'active';
    form.expires_at = hospital.active_license && hospital.active_license.expires_at ? hospital.active_license.expires_at.split('T')[0] : '';
    form.max_users = hospital.active_license ? hospital.active_license.max_users : 10;
    form.max_patients = hospital.active_license ? hospital.active_license.max_patients : 1000;
    showModal.value = true;
};

const updateLicense = () => {
    form.post(route('platform.hospitals.license', selectedHospital.value.id), {
        onSuccess: () => {
            showModal.value = false;
        }
    });
};
</script>

<template>
    <Head title="Gestion des Hôpitaux" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Plateforme SaaS : Hôpitaux</h2>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="hospitals"
                :actions="false"
            >
                <template #col-nom_firme="{ item }">
                    <span class="font-bold text-secondary-900">{{ item.nom_firme }}</span>
                </template>

                <template #col-license_status="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                          :class="{
                              'bg-emerald-100 text-emerald-800': item.active_license && item.active_license.status === 'active',
                              'bg-amber-100 text-amber-800': item.active_license && item.active_license.status === 'suspended',
                              'bg-rose-100 text-rose-800': item.active_license && item.active_license.status === 'expired',
                              'bg-gray-100 text-gray-800': !item.active_license
                          }">
                        {{ item.active_license ? item.active_license.status : 'Non licencié' }}
                    </span>
                </template>

                <template #col-license_expires_at="{ item }">
                    <span class="text-secondary-600">
                        {{ item.active_license && item.active_license.expires_at ? new Date(item.active_license.expires_at).toLocaleDateString('fr-FR') : 'Non défini' }}
                    </span>
                </template>

                <template #actions="{ item }">
                    <button @click="openLicenseModal(item)" class="text-primary-600 hover:text-primary-900 font-medium text-sm border border-primary-200 bg-primary-50 px-3 py-1 rounded-md">
                        Gérer Licence
                    </button>
                </template>
            </DataTable>
            
            <!-- Modal de gestion de licence -->
            <div v-if="showModal" class="fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="showModal = false"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                    <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                        <div>
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Licence : {{ selectedHospital?.nom_firme }}
                            </h3>
                            <div class="mt-4">
                                <form @submit.prevent="updateLicense">
                                    <div class="space-y-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Statut</label>
                                            <select v-model="form.license_status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                                <option value="active">Actif</option>
                                                <option value="suspended">Suspendu</option>
                                                <option value="expired">Expiré</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Date d'expiration</label>
                                            <input type="date" v-model="form.expires_at" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500" required>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Max Utilisateurs</label>
                                                <input type="number" v-model="form.max_users" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500" required>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Max Patients</label>
                                                <input type="number" v-model="form.max_patients" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-5 sm:mt-6 sm:flex sm:flex-row-reverse">
                                        <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:ml-3 sm:w-auto sm:text-sm">
                                            Enregistrer
                                        </button>
                                        <button type="button" @click="showModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:w-auto sm:text-sm">
                                            Annuler
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
