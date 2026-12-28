<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Building2, Phone, MapPin, Camera, Trash2, CheckCircle, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    hospital: { type: Object, required: true },
});

const logoInput = ref(null);
const previewUrl = ref(null);
const isDragging = ref(false);

const form = useForm({
    nom_firme: props.hospital?.nom_firme || '',
    adresse: props.hospital?.adresse || '',
    telephone: props.hospital?.telephone || '',
    logo: null,
});

const handleLogoSelect = (file) => {
    if (!file || !file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = (e) => { previewUrl.value = e.target.result; };
    reader.readAsDataURL(file);
    form.logo = file;
};

const onFileChange = (e) => handleLogoSelect(e.target.files[0]);
const onDrop = (e) => {
    isDragging.value = false;
    handleLogoSelect(e.dataTransfer.files[0]);
};

const removeLogo = () => {
    previewUrl.value = null;
    form.logo = null;
    if (logoInput.value) logoInput.value.value = '';
    form.post(route('hospital.logo.destroy'), { preserveScroll: true });
};

// Displayed logo: preview > stored logo > default icon
const currentLogoUrl = computed(() => {
    if (previewUrl.value) return previewUrl.value;
    if (props.hospital?.logo && props.hospital.logo !== 'default.png') {
        return '/storage/' + props.hospital.logo;
    }
    return null;
});

const submitForm = () => {
    form.post(route('hospital.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.logo = null;
            previewUrl.value = null;
            if (logoInput.value) logoInput.value.value = '';
        },
    });
};
</script>

<template>
    <section class="space-y-6">
        <!-- Section Header -->
        <div class="flex items-center gap-3 pb-4 border-b border-secondary-100">
            <div class="h-8 w-8 rounded-lg bg-emerald-50 flex items-center justify-center">
                <Building2 class="w-4 h-4 text-emerald-600" />
            </div>
            <div>
                <h2 class="text-base font-bold text-secondary-900">Paramètres de l'hôpital</h2>
                <p class="text-xs text-secondary-400 mt-0.5">Mettez à jour les informations et le logo de votre établissement.</p>
            </div>
        </div>

        <!-- Logo Upload -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
            <!-- Logo Preview -->
            <div class="relative flex-shrink-0 group">
                <div
                    class="h-24 w-24 rounded-2xl overflow-hidden border-2 border-dashed cursor-pointer transition-all duration-200"
                    :class="isDragging ? 'border-emerald-400 bg-emerald-50 scale-105' : 'border-secondary-200 hover:border-emerald-300'"
                    @click="logoInput.click()"
                    @dragover.prevent="isDragging = true"
                    @dragleave="isDragging = false"
                    @drop.prevent="onDrop"
                >
                    <!-- Logo stored or preview -->
                    <img
                        v-if="currentLogoUrl"
                        :src="currentLogoUrl"
                        class="h-full w-full object-contain p-2 bg-white"
                        alt="Logo hôpital"
                    />
                    <!-- Default placeholder -->
                    <div v-else class="h-full w-full bg-gradient-to-br from-emerald-50 to-teal-100 flex flex-col items-center justify-center gap-1">
                        <Building2 class="w-8 h-8 text-emerald-400" />
                        <span class="text-[9px] text-emerald-500 font-semibold uppercase tracking-wide">Logo</span>
                    </div>

                    <!-- Hover overlay -->
                    <div class="absolute inset-0 bg-secondary-900/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity rounded-2xl">
                        <Camera class="w-6 h-6 text-white" />
                    </div>
                </div>

                <div v-if="form.processing" class="absolute inset-0 bg-white/70 flex items-center justify-center rounded-2xl">
                    <div class="w-5 h-5 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
            </div>

            <!-- Logo Controls -->
            <div class="flex-1">
                <p class="text-sm font-semibold text-secondary-800 mb-1">Logo de l'hôpital</p>
                <p class="text-xs text-secondary-400 mb-3">PNG ou JPG recommandé. Si aucun logo n'est défini, le logo par défaut sera affiché.</p>
                <input type="file" ref="logoInput" class="hidden" accept="image/*" @change="onFileChange" />
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="logoInput.click()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-secondary-200 bg-white text-sm font-semibold text-secondary-700 hover:bg-secondary-50 hover:border-secondary-300 transition-all shadow-sm"
                    >
                        <Camera class="w-4 h-4" />
                        Changer le logo
                    </button>
                    <button
                        v-if="currentLogoUrl"
                        type="button"
                        @click="removeLogo"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-danger-200 bg-danger-50 text-sm font-semibold text-danger-600 hover:bg-danger-100 transition-all"
                    >
                        <Trash2 class="w-4 h-4" />
                        Supprimer le logo
                    </button>
                </div>
                <p v-if="!currentLogoUrl" class="mt-2 text-xs text-secondary-400 flex items-center gap-1">
                    <AlertTriangle class="w-3 h-3 text-amber-400" />
                    Le logo par défaut MediCare Pro sera utilisé.
                </p>
            </div>
        </div>

        <!-- Form Fields -->
        <form @submit.prevent="submitForm" class="space-y-4">
            <!-- Hospital Name -->
            <div>
                <label for="nom_firme" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Nom de l'hôpital
                </label>
                <div class="relative">
                    <Building2 class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                    <input
                        id="nom_firme"
                        type="text"
                        v-model="form.nom_firme"
                        required
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:bg-white transition-all"
                        placeholder="Nom de votre établissement"
                    />
                </div>
                <p v-if="form.errors.nom_firme" class="mt-1 text-xs text-danger-600">{{ form.errors.nom_firme }}</p>
            </div>

            <!-- Address -->
            <div>
                <label for="adresse" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Adresse
                </label>
                <div class="relative">
                    <MapPin class="absolute left-3.5 top-3 w-4 h-4 text-secondary-400" />
                    <textarea
                        id="adresse"
                        v-model="form.adresse"
                        rows="2"
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:bg-white transition-all resize-none"
                        placeholder="Adresse complète de l'établissement"
                    ></textarea>
                </div>
                <p v-if="form.errors.adresse" class="mt-1 text-xs text-danger-600">{{ form.errors.adresse }}</p>
            </div>

            <!-- Phone -->
            <div>
                <label for="telephone" class="block text-sm font-semibold text-secondary-700 mb-2">
                    Téléphone
                </label>
                <div class="relative">
                    <Phone class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                    <input
                        id="telephone"
                        type="tel"
                        v-model="form.telephone"
                        class="block w-full rounded-xl border-secondary-300 bg-secondary-50 pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:bg-white transition-all"
                        placeholder="+243 000 000 000"
                    />
                </div>
                <p v-if="form.errors.telephone" class="mt-1 text-xs text-danger-600">{{ form.errors.telephone }}</p>
            </div>

            <!-- Submit -->
            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:transform-none"
                >
                    <CheckCircle class="w-4 h-4" />
                    {{ form.processing ? 'Enregistrement...' : 'Mettre à jour l\'hôpital' }}
                </button>

                <Transition
                    enter-active-class="transition-all duration-300"
                    enter-from-class="opacity-0 scale-95"
                    enter-to-class="opacity-100 scale-100"
                    leave-to-class="opacity-0"
                >
                    <span v-if="form.recentlySuccessful" class="flex items-center gap-1.5 text-sm text-success-600 font-medium">
                        <CheckCircle class="w-4 h-4" />
                        Hôpital mis à jour !
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
