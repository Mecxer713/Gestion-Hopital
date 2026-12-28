<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, watch, ref, onMounted } from 'vue';
import { CheckCircle, XCircle, AlertTriangle, Info, X } from 'lucide-vue-next';

const page = usePage();
const flash = computed(() => page.props.flash);

const toasts = ref([]);
let idCounter = 0;

const TOAST_DURATION = 4000;

const toastConfig = {
    success: {
        bg: 'bg-white border-l-4 border-success-500',
        icon: CheckCircle,
        iconClass: 'text-success-500',
        titleClass: 'text-success-700',
        progressClass: 'bg-success-500',
        label: 'Succès',
    },
    error: {
        bg: 'bg-white border-l-4 border-danger-500',
        icon: XCircle,
        iconClass: 'text-danger-500',
        titleClass: 'text-danger-700',
        progressClass: 'bg-danger-500',
        label: 'Erreur',
    },
    warning: {
        bg: 'bg-white border-l-4 border-warning-500',
        icon: AlertTriangle,
        iconClass: 'text-warning-500',
        titleClass: 'text-warning-700',
        progressClass: 'bg-warning-500',
        label: 'Avertissement',
    },
    info: {
        bg: 'bg-white border-l-4 border-info-500',
        icon: Info,
        iconClass: 'text-info-500',
        titleClass: 'text-info-700',
        progressClass: 'bg-info-500',
        label: 'Information',
    },
};

const showToast = (msg, type = 'success') => {
    const id = ++idCounter;
    const toast = {
        id,
        message: msg,
        type,
        progress: 100,
        visible: true,
    };
    toasts.value.push(toast);

    // Animate progress bar
    const startTime = Date.now();
    const interval = setInterval(() => {
        const elapsed = Date.now() - startTime;
        const remaining = Math.max(0, 100 - (elapsed / TOAST_DURATION) * 100);
        const t = toasts.value.find(t => t.id === id);
        if (t) t.progress = remaining;
        if (remaining === 0) clearInterval(interval);
    }, 50);

    // Auto dismiss
    setTimeout(() => dismissToast(id), TOAST_DURATION);
};

const dismissToast = (id) => {
    const index = toasts.value.findIndex(t => t.id === id);
    if (index !== -1) toasts.value.splice(index, 1);
};

watch(() => page.props.flash, (newFlash) => {
    if (newFlash?.success) showToast(newFlash.success, 'success');
    if (newFlash?.error)   showToast(newFlash.error, 'error');
    if (newFlash?.warning) showToast(newFlash.warning, 'warning');
    if (newFlash?.info)    showToast(newFlash.info, 'info');
}, { deep: true });

// Refus d'une action lancée par un simple bouton : aucun champ ne peut porter le message.
const ACTIONS = ['facture', 'paiement', 'releve', 'hebergement', 'patient', 'delivrance', 'ordonnance', 'stock'];
watch(() => page.props.errors, (erreurs) => {
    ACTIONS.filter((cle) => erreurs?.[cle]).forEach((cle) => showToast(erreurs[cle], 'error'));
});

onMounted(() => {
    if (flash.value?.success) showToast(flash.value.success, 'success');
    if (flash.value?.error)   showToast(flash.value.error, 'error');
    if (flash.value?.warning) showToast(flash.value.warning, 'warning');
    if (flash.value?.info)    showToast(flash.value.info, 'info');
});
</script>

<template>
    <!-- Toast stack container -->
    <div class="fixed top-4 right-4 z-[100] flex flex-col gap-2 pointer-events-none" style="min-width: 320px; max-width: 400px;">
        <TransitionGroup
            tag="div"
            class="flex flex-col gap-2"
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 translate-x-8 scale-95"
            enter-to-class="opacity-100 translate-x-0 scale-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 translate-x-0 scale-100"
            leave-to-class="opacity-0 translate-x-8 scale-95"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto relative rounded-xl shadow-soft-lg overflow-hidden"
                :class="toastConfig[toast.type]?.bg"
            >
                <div class="flex items-start gap-3 p-4">
                    <!-- Icon -->
                    <component
                        :is="toastConfig[toast.type]?.icon"
                        class="w-5 h-5 flex-shrink-0 mt-0.5"
                        :class="toastConfig[toast.type]?.iconClass"
                    />

                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wide mb-0.5" :class="toastConfig[toast.type]?.titleClass">
                            {{ toastConfig[toast.type]?.label }}
                        </p>
                        <p class="text-sm text-secondary-700 leading-snug">{{ toast.message }}</p>
                    </div>

                    <!-- Close -->
                    <button
                        @click="dismissToast(toast.id)"
                        class="flex-shrink-0 text-secondary-400 hover:text-secondary-600 transition-colors mt-0.5"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Progress bar -->
                <div class="h-0.5 w-full bg-secondary-100">
                    <div
                        class="h-0.5 transition-all duration-75 ease-linear"
                        :class="toastConfig[toast.type]?.progressClass"
                        :style="{ width: toast.progress + '%' }"
                    ></div>
                </div>
            </div>
        </TransitionGroup>
    </div>
</template>
