<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldCheck, KeyRound, AlertTriangle, Users, UserCheck, Clock, Infinity } from 'lucide-vue-next';

const props = defineProps({
    activeLicense: Object,
    usage: Object,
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

const formatDate = (dateStr) => {
    if (!dateStr) return 'À vie';
    return new Date(dateStr).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
};

const daysLeft = (dateStr) => {
    if (!dateStr) return null;
    const diff = new Date(dateStr) - new Date();
    return Math.max(0, Math.ceil(diff / (1000 * 60 * 60 * 24)));
};
</script>

<template>
    <Head title="Licence & Abonnement" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary-100">
                    <KeyRound class="w-5 h-5 text-primary-600" />
                </div>
                <div>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Licence & Abonnement</h2>
                    <p class="text-sm text-secondary-400 mt-0.5">Gérez votre abonnement FAVORIX HEALTH</p>
                </div>
            </div>
        </template>

        <div class="max-w-4xl mx-auto space-y-5">

            <div v-if="usage" class="grid gap-4 sm:grid-cols-2">
                <div v-for="(u, nom) in { 'Comptes du personnel': usage.utilisateurs, 'Dossiers de patients': usage.patients }" :key="nom" class="rounded-2xl border border-secondary-200 bg-white p-5">
                    <p class="text-sm text-secondary-500">{{ nom }}</p>
                    <p class="text-2xl font-bold tabular-nums text-secondary-900">{{ u.utilise }}<span v-if="u.limite" class="text-base font-normal text-secondary-500"> sur {{ u.limite }}</span></p>
                </div>
            </div>

            <!-- Active License Card -->
            <div
                class="relative rounded-2xl overflow-hidden shadow-sm border"
                :class="activeLicense ? 'border-emerald-200' : 'border-orange-200'"
            >
                <!-- Gradient background -->
                <div
                    class="absolute inset-0"
                    :class="activeLicense
                        ? 'bg-gradient-to-br from-emerald-50 via-accent-50 to-white'
                        : 'bg-gradient-to-br from-orange-50 via-amber-50 to-white'"
                ></div>

                <!-- Decoration circles -->
                <div class="absolute -top-8 -right-8 w-40 h-40 rounded-full opacity-10"
                    :class="activeLicense ? 'bg-emerald-400' : 'bg-orange-400'">
                </div>
                <div class="absolute -bottom-6 -left-6 w-28 h-28 rounded-full opacity-5"
                    :class="activeLicense ? 'bg-accent-400' : 'bg-amber-400'">
                </div>

                <div class="relative p-6 sm:p-8">
                    <!-- Header -->
                    <div class="flex items-start gap-4 mb-6">
                        <div
                            class="flex-shrink-0 h-14 w-14 rounded-2xl flex items-center justify-center border-2 shadow-sm"
                            :class="activeLicense
                                ? 'bg-emerald-100 border-emerald-200 text-emerald-600'
                                : 'bg-orange-100 border-orange-200 text-orange-600'"
                        >
                            <ShieldCheck v-if="activeLicense" class="w-7 h-7" />
                            <AlertTriangle v-else class="w-7 h-7" />
                        </div>

                        <div class="flex-1">
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-xl font-bold" :class="activeLicense ? 'text-emerald-800' : 'text-orange-800'">
                                    {{ activeLicense ? 'Licence Active' : 'Aucune licence active' }}
                                </h3>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold"
                                    :class="activeLicense ? 'bg-emerald-200 text-emerald-800' : 'bg-orange-200 text-orange-800'"
                                >
                                    {{ activeLicense ? 'PREMIUM' : 'FREEMIUM' }}
                                </span>
                            </div>
                            <p class="text-sm mt-1" :class="activeLicense ? 'text-emerald-600' : 'text-orange-600'">
                                {{ activeLicense
                                    ? 'Votre établissement bénéficie d\'un accès illimité à toutes les fonctionnalités.'
                                    : 'Vous utilisez le mode restreint. Activez une licence pour lever les limitations.' }}
                            </p>
                        </div>
                    </div>

                    <!-- License Details Grid -->
                    <div v-if="activeLicense" class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <!-- Key -->
                        <div class="col-span-2 bg-white/60 backdrop-blur-sm rounded-xl p-4 border border-emerald-100">
                            <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wide mb-1">Clé de licence</p>
                            <p class="text-sm text-secondary-800 font-mono font-bold tracking-wider truncate">{{ activeLicense.key }}</p>
                        </div>

                        <!-- Expiration -->
                        <div class="bg-white/60 backdrop-blur-sm rounded-xl p-4 border border-emerald-100">
                            <div class="flex items-center gap-1.5 mb-1">
                                <Clock class="w-3.5 h-3.5 text-emerald-500" />
                                <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wide">Expire le</p>
                            </div>
                            <p class="text-sm text-secondary-800 font-semibold">{{ formatDate(activeLicense.expires_at) }}</p>
                            <p v-if="daysLeft(activeLicense.expires_at) !== null" class="text-xs text-emerald-600 mt-0.5">
                                {{ daysLeft(activeLicense.expires_at) }} jours restants
                            </p>
                        </div>

                        <!-- Quotas -->
                        <div class="bg-white/60 backdrop-blur-sm rounded-xl p-4 border border-emerald-100">
                            <div class="flex items-center gap-1.5 mb-2">
                                <Users class="w-3.5 h-3.5 text-emerald-500" />
                                <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wide">Quotas</p>
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-secondary-500">Utilisateurs</span>
                                    <span class="font-bold text-secondary-800">{{ activeLicense.max_users }}</span>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-secondary-500">Patients</span>
                                    <span class="font-bold text-secondary-800">{{ activeLicense.max_patients }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Freemium message -->
                    <div v-else class="bg-white/60 rounded-xl p-4 border border-orange-100">
                        <p class="text-sm text-orange-700">
                            En mode freemium, l'accès sera bloqué après la limite de consultations atteinte.
                            Contactez votre administrateur pour obtenir une clé de licence.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Activate License Form -->
            <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                <div class="px-6 py-5 border-b border-secondary-100 flex items-center gap-3">
                    <div class="h-9 w-9 rounded-xl bg-primary-50 flex items-center justify-center">
                        <KeyRound class="w-5 h-5 text-primary-600" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-secondary-900">Activer une clé de licence</h3>
                        <p class="text-xs text-secondary-400 mt-0.5">Saisissez la clé fournie par votre fournisseur</p>
                    </div>
                </div>

                <div class="p-6">
                    <form @submit.prevent="activateLicense" class="max-w-lg">
                        <div>
                            <label for="license_key" class="block text-sm font-semibold text-secondary-700 mb-2">
                                Clé de licence
                            </label>
                            <div class="relative">
                                <KeyRound class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                                <input
                                    type="text"
                                    id="license_key"
                                    v-model="form.license_key"
                                    class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-4 py-3 text-sm font-mono uppercase text-secondary-900 placeholder-secondary-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                                    placeholder="EX: ABCD-1234-EFGH-5678"
                                    required
                                />
                            </div>
                            <p v-if="form.errors.license_key" class="mt-2 text-sm text-danger-600 flex items-center gap-1">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                {{ form.errors.license_key }}
                            </p>
                        </div>

                        <div class="mt-5">
                            <button
                                type="submit"
                                :disabled="form.processing || !form.license_key.trim()"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-primary-600 to-primary-700 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                            >
                                <ShieldCheck class="w-4 h-4" />
                                {{ form.processing ? 'Validation...' : 'Valider la licence' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
