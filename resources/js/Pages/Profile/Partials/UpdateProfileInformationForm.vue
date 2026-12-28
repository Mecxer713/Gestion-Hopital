<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, computed } from 'vue';
import { Link, useForm, usePage, router } from '@inertiajs/vue3';
import { Camera, Trash2, User, Mail, Shield, Building2, CheckCircle, Eye, EyeOff } from 'lucide-vue-next';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});

const user = usePage().props.auth.user;
const avatarInput = ref(null);
const previewUrl = ref(null);
const isDragging = ref(false);

const form = useForm({
    name: user.name,
    email: user.email,
    avatar: null,
});

// Live preview before submit
const handleFileSelect = (file) => {
    if (!file || !file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = (e) => { previewUrl.value = e.target.result; };
    reader.readAsDataURL(file);
    form.avatar = file;
    // Auto-submit avatar
    form.post(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            previewUrl.value = null;
            if (avatarInput.value) avatarInput.value.value = '';
        },
    });
};

const onFileChange = (e) => handleFileSelect(e.target.files[0]);

const onDrop = (e) => {
    isDragging.value = false;
    handleFileSelect(e.dataTransfer.files[0]);
};

const removeAvatar = () => {
    previewUrl.value = null;
    router.delete(route('profile.avatar.destroy'), { preserveScroll: true });
};

const currentAvatarUrl = computed(() => previewUrl.value || user.avatar_url);

const submitForm = () => {
    form.post(route('profile.update'), { preserveScroll: true });
};
</script>

<template>
    <section class="space-y-6">
        <!-- Section Header -->
        <div class="flex items-center gap-3 pb-4 border-b border-secondary-100">
            <div class="h-8 w-8 rounded-lg bg-primary-50 flex items-center justify-center">
                <User class="w-4 h-4 text-primary-600" />
            </div>
            <div>
                <h2 class="text-base font-bold text-secondary-900">Informations du profil</h2>
                <p class="text-xs text-secondary-400 mt-0.5">Mettez à jour votre photo et vos informations personnelles.</p>
            </div>
        </div>

        <!-- Avatar Upload Zone -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
            <!-- Avatar Preview -->
            <div class="relative flex-shrink-0 group">
                <div
                    class="h-24 w-24 rounded-2xl overflow-hidden border-2 border-dashed transition-all duration-200 cursor-pointer"
                    :class="isDragging ? 'border-primary-400 bg-primary-50 scale-105' : 'border-secondary-200 hover:border-primary-300'"
                    @click="avatarInput.click()"
                    @dragover.prevent="isDragging = true"
                    @dragleave="isDragging = false"
                    @drop.prevent="onDrop"
                >
                    <img
                        v-if="currentAvatarUrl"
                        :src="currentAvatarUrl"
                        class="h-full w-full object-cover"
                        alt="Avatar"
                    />
                    <div v-else class="h-full w-full bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center">
                        <span class="text-3xl font-bold text-primary-600">
                            {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                        </span>
                    </div>

                    <!-- Hover overlay -->
                    <div class="absolute inset-0 bg-secondary-900/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity rounded-2xl">
                        <Camera class="w-6 h-6 text-white" />
                    </div>
                </div>

                <!-- Processing indicator -->
                <div v-if="form.processing" class="absolute inset-0 bg-white/70 flex items-center justify-center rounded-2xl">
                    <div class="w-5 h-5 border-2 border-primary-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
            </div>

            <!-- Upload Controls -->
            <div class="flex-1">
                <p class="text-sm font-semibold text-secondary-800 mb-1">Photo de profil</p>
                <p class="text-xs text-secondary-400 mb-3">JPG, PNG ou GIF — max. 2 MB. Cliquez ou glissez-déposez.</p>
                <input
                    type="file"
                    ref="avatarInput"
                    class="hidden"
                    accept="image/*"
                    @change="onFileChange"
                />
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="avatarInput.click()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-secondary-200 bg-white text-sm font-semibold text-secondary-700 hover:bg-secondary-50 hover:border-secondary-300 transition-all shadow-sm"
                    >
                        <Camera class="w-4 h-4" />
                        Changer la photo
                    </button>
                    <button
                        v-if="user.avatar_url || previewUrl"
                        type="button"
                        @click="removeAvatar"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-danger-200 bg-danger-50 text-sm font-semibold text-danger-600 hover:bg-danger-100 transition-all"
                    >
                        <Trash2 class="w-4 h-4" />
                        Supprimer
                    </button>
                </div>
                <p v-if="form.errors.avatar" class="mt-2 text-xs text-danger-600 flex items-center gap-1">
                    {{ form.errors.avatar }}
                </p>
            </div>
        </div>

        <!-- Form Fields -->
        <form @submit.prevent="submitForm" class="space-y-4">
            <!-- Name -->
            <div>
                <label for="name" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Nom complet
                </label>
                <div class="relative">
                    <User class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                    <input
                        id="name"
                        type="text"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-4 py-2.5 text-sm text-secondary-900 placeholder-secondary-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all"
                        placeholder="Votre nom complet"
                    />
                </div>
                <p v-if="form.errors.name" class="mt-1 text-xs text-danger-600">{{ form.errors.name }}</p>
            </div>

            <!-- Email (readonly) -->
            <div>
                <label for="email" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Adresse e-mail
                </label>
                <div class="relative">
                    <Mail class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-300" />
                    <input
                        id="email"
                        type="email"
                        v-model="form.email"
                        readonly
                        autocomplete="username"
                        class="block w-full rounded-xl border-secondary-200 bg-secondary-100 pl-10 pr-4 py-2.5 text-sm text-secondary-500 cursor-not-allowed"
                    />
                </div>
                <p class="mt-1 text-xs text-secondary-400">L'adresse e-mail ne peut pas être modifiée.</p>
            </div>

            <!-- User role badge -->
            <div class="flex items-center gap-2 pt-1">
                <Shield class="w-4 h-4 text-secondary-400" />
                <div class="flex flex-wrap gap-1.5">
                    <span
                        v-for="role in user.roles"
                        :key="role"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 border border-primary-100"
                    >
                        {{ role }}
                    </span>
                </div>
            </div>

            <!-- Hospital info (if linked) -->
            <div v-if="user.proprietaite" class="flex items-center gap-2 text-xs text-secondary-500">
                <Building2 class="w-3.5 h-3.5" />
                <span>{{ user.proprietaite.nom_firme }}</span>
            </div>

            <!-- Submit -->
            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-primary-600 to-primary-700 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:transform-none"
                >
                    <CheckCircle class="w-4 h-4" />
                    {{ form.processing ? 'Enregistrement...' : 'Enregistrer les modifications' }}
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
                        Sauvegardé !
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
