<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import HospitalSettingsForm from './Partials/HospitalSettingsForm.vue';
import TwoFactorAuthenticationForm from './Partials/TwoFactorAuthenticationForm.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { User, Shield, Building2 } from 'lucide-vue-next';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
    hospital: { type: Object, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => user.value?.roles?.some(r => ['SuperAdmin', 'Admin'].includes(r)));
</script>

<template>
    <Head title="Mon Profil" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="relative">
                    <img
                        v-if="$page.props.auth.user?.avatar_url && !$page.props.auth.user?.avatar_url?.includes('ui-avatars')"
                        :src="$page.props.auth.user.avatar_url"
                        class="h-12 w-12 rounded-xl object-cover ring-2 ring-white shadow-sm"
                        alt="Avatar"
                    />
                    <div v-else class="h-12 w-12 rounded-xl bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center text-primary-700 font-bold text-lg shadow-sm">
                        {{ $page.props.auth.user?.name?.charAt(0)?.toUpperCase() }}
                    </div>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-secondary-900 tracking-tight">Mon Profil</h2>
                    <p class="text-sm text-secondary-400 mt-0.5">Gérez vos informations et la sécurité de votre compte</p>
                </div>
            </div>
        </template>

        <div class="max-w-4xl mx-auto space-y-5">

            <!-- Tab-style sections -->
            <!-- Profile Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                <div class="p-6 sm:p-8">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </div>
            </div>

            <!-- Password -->
            <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                <div class="p-6 sm:p-8">
                    <UpdatePasswordForm />
                </div>
            </div>

            <!-- Two Factor Auth -->
            <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                <div class="p-6 sm:p-8">
                    <TwoFactorAuthenticationForm />
                </div>
            </div>

            <!-- Hospital Settings (Admin/SuperAdmin only if linked to hospital) -->
            <div v-if="hospital && isAdmin" class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                <div class="p-6 sm:p-8">
                    <HospitalSettingsForm :hospital="hospital" />
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
