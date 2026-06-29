<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, watch, ref, onMounted } from 'vue';

const page = usePage();

const flash = computed(() => page.props.flash);

const show = ref(false);
const message = ref('');
const type = ref('success'); // 'success' or 'error'

const showNotification = (msg, msgType = 'success') => {
    message.value = msg;
    type.value = msgType;
    show.value = true;

    // Masquer après 3.5 secondes
    setTimeout(() => {
        show.value = false;
    }, 3500);
};

// Écouter les changements des propriétés Inertia
watch(() => page.props.flash, (newFlash) => {
    if (newFlash.success) {
        showNotification(newFlash.success, 'success');
    } else if (newFlash.error) {
        showNotification(newFlash.error, 'error');
    }
}, { deep: true });

onMounted(() => {
    if (flash.value?.success) {
        showNotification(flash.value.success, 'success');
    } else if (flash.value?.error) {
        showNotification(flash.value.error, 'error');
    }
});
</script>

<template>
    <Transition
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="show" class="fixed top-4 right-4 z-50 flex items-center p-4 max-w-sm rounded-2xl shadow-soft font-medium text-white transition-all" :class="{
            'bg-emerald-600': type === 'success',
            'bg-rose-600': type === 'error'
        }">
            <!-- Icon -->
            <div class="mr-3">
                <svg v-if="type === 'success'" class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg v-else class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            
            <div class="text-sm">
                {{ message }}
            </div>
            
            <!-- Close button -->
            <button @click="show = false" class="ml-4 flex-shrink-0 text-white/70 hover:text-white transition-colors focus:outline-none">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </Transition>
</template>
