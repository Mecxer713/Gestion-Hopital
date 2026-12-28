<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useForm } from '@inertiajs/vue3';

const logoutForm = useForm({});

const logout = () => {
    logoutForm.post(route('logout'));
};
</script>

<template>
    <Head title="Licence Expirée" />

    <div class="min-h-screen bg-secondary-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <ApplicationLogo class="mx-auto mb-10 h-14 w-auto" />
            <div class="flex justify-center">
                <div class="h-16 w-16 bg-rose-100 rounded-full flex items-center justify-center">
                    <svg class="h-10 w-10 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-secondary-900">
                Licence Invalide ou Expirée
            </h2>
            <p class="mt-2 text-center text-sm text-secondary-600">
                L'accès à l'application a été restreint. Veuillez contacter l'administrateur de la plateforme pour régulariser la situation de votre hôpital.
            </p>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
                <form @submit.prevent="logout" class="space-y-6">
                    <div>
                        <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                            Se déconnecter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
