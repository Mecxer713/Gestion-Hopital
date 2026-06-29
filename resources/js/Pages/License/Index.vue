<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldCheck, KeyRound, AlertTriangle } from 'lucide-vue-next';

defineProps({
    activeLicense: Object,
});

const form = useForm({
    license_key: '',
});

const activateLicense = () => {
    form.post(route('license.activate'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Gestion de Licence" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Licence et Abonnement</h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- État actuel de la licence -->
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-secondary-200 overflow-hidden">
                    <div class="p-6 sm:p-10">
                        <div class="flex items-start gap-6">
                            <div class="flex-shrink-0">
                                <div v-if="activeLicense" class="h-14 w-14 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-200">
                                    <ShieldCheck class="w-8 h-8" />
                                </div>
                                <div v-else class="h-14 w-14 rounded-xl bg-orange-50 flex items-center justify-center text-orange-600 border border-orange-200">
                                    <AlertTriangle class="w-8 h-8" />
                                </div>
                            </div>
                            
                            <div class="flex-1">
                                <h3 class="text-xl font-semibold text-secondary-900">
                                    {{ activeLicense ? 'Licence Active' : 'Aucune licence active' }}
                                </h3>
                                
                                <div v-if="activeLicense" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm font-medium text-secondary-500">Clé de licence</p>
                                        <p class="mt-1 text-sm text-secondary-900 font-mono">{{ activeLicense.key }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-secondary-500">Date d'expiration</p>
                                        <p class="mt-1 text-sm text-secondary-900">
                                            {{ activeLicense.expires_at ? new Date(activeLicense.expires_at).toLocaleDateString('fr-FR') : 'À vie' }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-secondary-500">Utilisateurs autorisés</p>
                                        <p class="mt-1 text-sm text-secondary-900">{{ activeLicense.max_users }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-secondary-500">Patients autorisés</p>
                                        <p class="mt-1 text-sm text-secondary-900">{{ activeLicense.max_patients }}</p>
                                    </div>
                                </div>
                                
                                <div v-else class="mt-2 text-secondary-600">
                                    <p>Vous utilisez actuellement l'application en mode restreint (Freemium). Une fois la limite atteinte, l'accès aux fonctionnalités sera bloqué.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activer une nouvelle licence -->
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-secondary-200 overflow-hidden">
                    <div class="p-6 sm:p-10">
                        <div class="flex items-start gap-4">
                            <div class="h-10 w-10 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center">
                                <KeyRound class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-secondary-900">Activer une clé de licence</h3>
                                <p class="text-sm text-secondary-500 mt-1">Saisissez la clé de licence fournie par votre administrateur pour activer ou renouveler votre abonnement.</p>
                            </div>
                        </div>

                        <form @submit.prevent="activateLicense" class="mt-6 max-w-xl">
                            <div>
                                <label for="license_key" class="block text-sm font-medium text-secondary-700">Clé de licence</label>
                                <div class="mt-2">
                                    <input 
                                        type="text" 
                                        id="license_key" 
                                        v-model="form.license_key" 
                                        class="block w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm font-mono uppercase" 
                                        placeholder="EX: ABCD-1234-EFGH-5678"
                                        required
                                    >
                                </div>
                                <p v-if="form.errors.license_key" class="mt-2 text-sm text-red-600" id="email-error">{{ form.errors.license_key }}</p>
                            </div>

                            <div class="mt-6">
                                <button 
                                    type="submit" 
                                    :disabled="form.processing"
                                    class="inline-flex justify-center rounded-xl border border-transparent bg-primary-600 py-2.5 px-4 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-50 transition-all duration-200"
                                >
                                    Valider la licence
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
