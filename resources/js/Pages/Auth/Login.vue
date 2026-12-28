<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, Lock } from 'lucide-vue-next';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    canRegister: {
        type: Boolean,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Connexion" />

        <div class="mb-8">
            <h2 class="text-2xl font-bold leading-9 tracking-tight text-secondary-900">
                Connectez-vous à votre compte
            </h2>
            <p v-if="canRegister" class="mt-2 text-sm leading-6 text-secondary-500">
                Ou <Link :href="route('register')" class="font-medium text-primary-600 hover:text-primary-500">créez un nouveau compte professionnel</Link>
            </p>
        </div>

        <div v-if="status" class="mb-4 text-sm font-medium text-emerald-600 bg-emerald-50 p-3 rounded-lg border border-emerald-200">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div>
                <InputLabel for="email" value="Adresse Email" class="text-secondary-900 font-medium" />

                <div class="mt-2 relative rounded-xl shadow-sm">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <Mail class="h-5 w-5 text-secondary-400" aria-hidden="true" />
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full rounded-xl border-0 py-3 pl-10 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 placeholder:text-secondary-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="docteur@hopital.com"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between mt-4">
                    <InputLabel for="password" value="Mot de passe" class="text-secondary-900 font-medium" />
                    
                    <div class="text-sm">
                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="font-medium text-primary-600 hover:text-primary-500 transition-colors"
                        >
                            Mot de passe oublié ?
                        </Link>
                    </div>
                </div>

                <div class="mt-2 relative rounded-xl shadow-sm">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <Lock class="h-5 w-5 text-secondary-400" aria-hidden="true" />
                    </div>
                    <TextInput
                        id="password"
                        type="password"
                        class="block w-full rounded-xl border-0 py-3 pl-10 text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 placeholder:text-secondary-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 transition-all"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center">
                <Checkbox name="remember" v-model:checked="form.remember" id="remember-me" class="h-4 w-4 rounded border-secondary-300 text-primary-600 focus:ring-primary-600" />
                <label for="remember-me" class="ml-3 block text-sm leading-6 text-secondary-700">Se souvenir de moi</label>
            </div>

            <div>
                <PrimaryButton
                    class="flex w-full justify-center rounded-xl bg-primary-600 px-3 py-3 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition-all transform active:scale-95"
                    :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                    :disabled="form.processing"
                >
                    <svg v-if="form.processing" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Se connecter
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
