<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Lock, Eye, EyeOff, ShieldCheck, CheckCircle } from 'lucide-vue-next';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};

// Password strength indicator
const passwordStrength = computed(() => {
    const p = form.password;
    if (!p) return { score: 0, label: '', color: '' };
    let score = 0;
    if (p.length >= 8) score++;
    if (/[A-Z]/.test(p)) score++;
    if (/[0-9]/.test(p)) score++;
    if (/[^A-Za-z0-9]/.test(p)) score++;
    const levels = [
        { score: 0, label: '', color: '' },
        { score: 1, label: 'Faible', color: 'bg-danger-500' },
        { score: 2, label: 'Moyen', color: 'bg-warning-500' },
        { score: 3, label: 'Bon', color: 'bg-info-500' },
        { score: 4, label: 'Fort', color: 'bg-success-500' },
    ];
    return levels[score] || levels[0];
});

const passwordsMatch = computed(() =>
    form.password && form.password_confirmation && form.password === form.password_confirmation
);
</script>

<template>
    <section class="space-y-6">
        <!-- Section Header -->
        <div class="flex items-center gap-3 pb-4 border-b border-secondary-100">
            <div class="h-8 w-8 rounded-lg bg-amber-50 flex items-center justify-center">
                <Lock class="w-4 h-4 text-amber-600" />
            </div>
            <div>
                <h2 class="text-base font-bold text-secondary-900">Sécurité du compte</h2>
                <p class="text-xs text-secondary-400 mt-0.5">Utilisez un mot de passe long et aléatoire pour sécuriser votre compte.</p>
            </div>
        </div>

        <form @submit.prevent="updatePassword" class="space-y-4">
            <!-- Current password -->
            <div>
                <label for="current_password" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Mot de passe actuel
                </label>
                <div class="relative">
                    <Lock class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                    <input
                        id="current_password"
                        ref="currentPasswordInput"
                        v-model="form.current_password"
                        :type="showCurrent ? 'text' : 'password'"
                        autocomplete="current-password"
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-10 py-2.5 text-sm text-secondary-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                        placeholder="••••••••"
                    />
                    <button
                        type="button"
                        @click="showCurrent = !showCurrent"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary-400 hover:text-secondary-600 transition-colors"
                    >
                        <Eye v-if="!showCurrent" class="w-4 h-4" />
                        <EyeOff v-else class="w-4 h-4" />
                    </button>
                </div>
                <p v-if="form.errors.current_password" class="mt-1 text-xs text-danger-600">{{ form.errors.current_password }}</p>
            </div>

            <!-- New password -->
            <div>
                <label for="password" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Nouveau mot de passe
                </label>
                <div class="relative">
                    <ShieldCheck class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                    <input
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        :type="showNew ? 'text' : 'password'"
                        autocomplete="new-password"
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-10 py-2.5 text-sm text-secondary-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                        placeholder="••••••••"
                    />
                    <button
                        type="button"
                        @click="showNew = !showNew"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary-400 hover:text-secondary-600 transition-colors"
                    >
                        <Eye v-if="!showNew" class="w-4 h-4" />
                        <EyeOff v-else class="w-4 h-4" />
                    </button>
                </div>

                <!-- Strength indicator -->
                <div v-if="form.password" class="mt-2">
                    <div class="flex gap-1 mb-1">
                        <div
                            v-for="i in 4" :key="i"
                            class="h-1 flex-1 rounded-full transition-all duration-300"
                            :class="i <= passwordStrength.score ? passwordStrength.color : 'bg-secondary-100'"
                        ></div>
                    </div>
                    <p class="text-xs" :class="{
                        'text-danger-600': passwordStrength.score === 1,
                        'text-warning-600': passwordStrength.score === 2,
                        'text-info-600': passwordStrength.score === 3,
                        'text-success-600': passwordStrength.score === 4,
                    }">Force : {{ passwordStrength.label }}</p>
                </div>
                <p v-if="form.errors.password" class="mt-1 text-xs text-danger-600">{{ form.errors.password }}</p>
            </div>

            <!-- Confirm password -->
            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Confirmer le mot de passe
                </label>
                <div class="relative">
                    <ShieldCheck class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showConfirm ? 'text' : 'password'"
                        autocomplete="new-password"
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-10 py-2.5 text-sm text-secondary-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                        :class="form.password_confirmation && !passwordsMatch ? 'border-danger-300 focus:ring-danger-400' : ''"
                        placeholder="••••••••"
                    />
                    <button
                        type="button"
                        @click="showConfirm = !showConfirm"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary-400 hover:text-secondary-600 transition-colors"
                    >
                        <Eye v-if="!showConfirm" class="w-4 h-4" />
                        <EyeOff v-else class="w-4 h-4" />
                    </button>
                    <!-- Match indicator -->
                    <CheckCircle
                        v-if="passwordsMatch"
                        class="absolute right-9 top-1/2 -translate-y-1/2 w-4 h-4 text-success-500"
                    />
                </div>
                <p v-if="form.password_confirmation && !passwordsMatch" class="mt-1 text-xs text-danger-600">Les mots de passe ne correspondent pas.</p>
                <p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-danger-600">{{ form.errors.password_confirmation }}</p>
            </div>

            <!-- Submit -->
            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing || !form.current_password || !form.password || !passwordsMatch"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-amber-500 to-orange-600 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:transform-none"
                >
                    <Lock class="w-4 h-4" />
                    {{ form.processing ? 'Mise à jour...' : 'Mettre à jour le mot de passe' }}
                </button>

                <Transition
                    enter-active-class="transition-all duration-300"
                    enter-from-class="opacity-0 scale-95"
                    enter-to-class="opacity-100 scale-100"
                    leave-active-class="transition-all duration-200"
                    leave-to-class="opacity-0"
                >
                    <span v-if="form.recentlySuccessful" class="flex items-center gap-1.5 text-sm text-success-600 font-medium">
                        <CheckCircle class="w-4 h-4" />
                        Mot de passe mis à jour !
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
