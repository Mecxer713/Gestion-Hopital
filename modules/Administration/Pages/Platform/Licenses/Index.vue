<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ShieldCheck, ShieldAlert, Key, Copy, Eye, EyeOff, Ban, KeyRound } from 'lucide-vue-next';
import BarreTable from '@/Components/BarreTable.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    licenses: Object,
    proprietaires: Array,
    outils: Object,
});

// UI State
const visibleKeys = ref(new Set());
const revokingLicense = ref(null);
const renewingLicense = ref(null);
const generatingLicense = ref(false);

const toggleKeyVisibility = (id) => {
    if (visibleKeys.value.has(id)) {
        visibleKeys.value.delete(id);
    } else {
        visibleKeys.value.add(id);
    }
};

const copyKey = async (key) => {
    try {
        await navigator.clipboard.writeText(key);
        // Could add a toast notification here
        alert('Clé copiée dans le presse-papiers');
    } catch (err) {
        console.error('Failed to copy', err);
    }
};

// Forms
const generateForm = useForm({
    max_users: 10,
    max_patients: 1000,
    expires_at: '',
});

const revokeForm = useForm({
    reason: '',
});

const renewForm = useForm({
    expires_at: '',
});

const generate = () => {
    generateForm.post(route('platform.licenses.store'), {
        preserveScroll: true,
        onSuccess: () => {
            generatingLicense.value = false;
            generateForm.reset();
        },
    });
};

const openRevokeModal = (license) => {
    revokingLicense.value = license;
    revokeForm.reason = '';
};

const revoke = () => {
    revokeForm.put(route('platform.licenses.revoke', revokingLicense.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            revokingLicense.value = null;
            revokeForm.reset();
        },
    });
};

const openRenewModal = (license) => {
    renewingLicense.value = license;
    renewForm.expires_at = '';
};

const renew = () => {
    renewForm.put(route('platform.licenses.renew', renewingLicense.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            renewingLicense.value = null;
            renewForm.reset();
        },
    });
};

const formatDate = (dateString) => {
    if (!dateString) return 'Jamais';
    return new Date(dateString).toLocaleDateString('fr-FR', {
        year: 'numeric', month: 'short', day: 'numeric'
    });
};
</script>

<template>
    <Head title="Gestion des Licences" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Gestion des Licences (SaaS)</h2>
                    <p class="text-sm text-secondary-400 mt-0.5">Administration centrale des clés de licence des hôpitaux</p>
                </div>
                <div>
                    <button @click="generatingLicense = true" class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold text-white bg-primary-600 rounded-xl hover:bg-primary-700 transition-colors shadow-sm gap-2">
                        <KeyRound class="w-4 h-4" />
                        Générer une clé
                    </button>
                </div>
            </div>
        </template>

        <div class="space-y-6 max-w-7xl mx-auto">
            
            <div class="bg-white border border-secondary-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="border-b border-secondary-200 p-4"><BarreTable :outils="outils" /></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-secondary-200">
                        <thead class="bg-secondary-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-secondary-500 uppercase tracking-wider">Hôpital</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-secondary-500 uppercase tracking-wider">Clé de Licence</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-secondary-500 uppercase tracking-wider">Statut</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-secondary-500 uppercase tracking-wider">Expiration</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold text-secondary-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-secondary-100 bg-white">
                            <tr v-for="license in licenses.data" :key="license.id" class="hover:bg-secondary-50/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-lg bg-primary-50 flex items-center justify-center text-primary-600 font-bold">
                                            {{ license.proprietaite?.nom_firme?.charAt(0) || '?' }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-secondary-900">{{ license.proprietaite?.nom_firme || 'Non assigné' }}</div>
                                            <div class="text-xs text-secondary-500">Générée le {{ formatDate(license.created_at) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <code class="px-2 py-1 bg-secondary-100 text-secondary-800 rounded font-mono text-sm border border-secondary-200">
                                            {{ visibleKeys.has(license.id) ? license.key : '••••-••••-••••-••••' }}
                                        </code>
                                        <button @click="toggleKeyVisibility(license.id)" class="text-secondary-400 hover:text-secondary-600 transition-colors p-1" title="Afficher/Masquer">
                                            <EyeOff v-if="visibleKeys.has(license.id)" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                        <button @click="copyKey(license.key)" class="text-secondary-400 hover:text-primary-600 transition-colors p-1" title="Copier">
                                            <Copy class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': license.status === 'active',
                                            'bg-rose-50 text-rose-700 border-rose-200': license.status === 'revoked',
                                            'bg-amber-50 text-amber-700 border-amber-200': license.status === 'expired',
                                            'bg-secondary-50 text-secondary-700 border-secondary-200': license.status === 'suspended'
                                        }">
                                        <ShieldCheck v-if="license.status === 'active'" class="w-3.5 h-3.5" />
                                        <Ban v-else-if="license.status === 'revoked'" class="w-3.5 h-3.5" />
                                        <ShieldAlert v-else class="w-3.5 h-3.5" />
                                        {{ license.status.charAt(0).toUpperCase() + license.status.slice(1) }}
                                    </span>
                                    <p v-if="license.status === 'revoked'" class="text-[10px] text-rose-500 mt-1 max-w-[150px] truncate" :title="license.revocation_reason">
                                        {{ license.revocation_reason }}
                                    </p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary-600">
                                    {{ formatDate(license.expires_at) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex items-center justify-end gap-2">
                                        <button v-if="license.status !== 'revoked'" @click="openRevokeModal(license)" class="text-rose-600 hover:text-rose-900 transition-colors text-xs font-semibold px-2 py-1 rounded hover:bg-rose-50">
                                            Révoquer
                                        </button>
                                        <button v-if="license.status === 'revoked' || license.status === 'expired'" @click="openRenewModal(license)" class="text-emerald-600 hover:text-emerald-900 transition-colors text-xs font-semibold px-2 py-1 rounded hover:bg-emerald-50">
                                            Renouveler
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="licenses.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-secondary-500">
                                    Aucune licence trouvée.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :page="licenses" class="border-t border-secondary-100 px-6 py-4" />
            </div>

            <!-- Generate Modal -->
            <Modal :show="generatingLicense" @close="generatingLicense = false" maxWidth="md">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-secondary-900 mb-4">Générer une nouvelle clé de licence</h3>
                    <form @submit.prevent="generate" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Utilisateurs Max</label>
                            <input v-model="generateForm.max_users" type="number" min="1" class="mt-1 block w-full rounded-xl border-secondary-300 focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Patients Max</label>
                            <input v-model="generateForm.max_patients" type="number" min="1" class="mt-1 block w-full rounded-xl border-secondary-300 focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Date d'expiration (Optionnel)</label>
                            <input v-model="generateForm.expires_at" type="date" class="mt-1 block w-full rounded-xl border-secondary-300 focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
                        </div>
                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" @click="generatingLicense = false" class="px-4 py-2 text-sm font-medium text-secondary-700 bg-white border border-secondary-300 rounded-xl hover:bg-secondary-50">Annuler</button>
                            <button type="submit" :disabled="generateForm.processing" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-xl hover:bg-primary-700">Générer</button>
                        </div>
                    </form>
                </div>
            </Modal>

            <!-- Revoke Modal -->
            <Modal :show="revokingLicense !== null" @close="revokingLicense = null" maxWidth="md">
                <div class="p-6">
                    <div class="flex items-center gap-3 mb-4 text-rose-600">
                        <div class="p-2 bg-rose-100 rounded-full"><Ban class="w-6 h-6" /></div>
                        <h3 class="text-lg font-bold">Révoquer la licence</h3>
                    </div>
                    <p class="text-sm text-secondary-600 mb-4">Cette action invalidera immédiatement la clé pour l'hôpital concerné. L'hôpital perdra accès aux fonctionnalités SaaS.</p>
                    <form @submit.prevent="revoke" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Motif de la révocation</label>
                            <textarea v-model="revokeForm.reason" rows="3" required class="mt-1 block w-full rounded-xl border-secondary-300 focus:border-rose-500 focus:ring-rose-500 sm:text-sm" placeholder="Non-paiement, fraude, fin de contrat..."></textarea>
                        </div>
                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" @click="revokingLicense = null" class="px-4 py-2 text-sm font-medium text-secondary-700 bg-white border border-secondary-300 rounded-xl hover:bg-secondary-50">Annuler</button>
                            <button type="submit" :disabled="revokeForm.processing" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 border border-transparent rounded-xl hover:bg-rose-700">Confirmer la révocation</button>
                        </div>
                    </form>
                </div>
            </Modal>

            <!-- Renew Modal -->
            <Modal :show="renewingLicense !== null" @close="renewingLicense = null" maxWidth="md">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-secondary-900 mb-4">Renouveler / Réactiver la licence</h3>
                    <form @submit.prevent="renew" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-secondary-700">Nouvelle date d'expiration</label>
                            <input v-model="renewForm.expires_at" type="date" required class="mt-1 block w-full rounded-xl border-secondary-300 focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" @click="renewingLicense = null" class="px-4 py-2 text-sm font-medium text-secondary-700 bg-white border border-secondary-300 rounded-xl hover:bg-secondary-50">Annuler</button>
                            <button type="submit" :disabled="renewForm.processing" class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 border border-transparent rounded-xl hover:bg-emerald-700">Renouveler</button>
                        </div>
                    </form>
                </div>
            </Modal>
        </div>
    </AuthenticatedLayout>
</template>
