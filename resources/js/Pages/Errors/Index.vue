<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { AlertCircle, Lock, ServerCrash, Ghost, Home, ArrowLeft } from 'lucide-vue-next';

const props = defineProps({
    status: Number,
});

const title = computed(() => {
    return {
        503: 'Service Indisponible',
        500: 'Erreur Serveur',
        404: 'Page Non Trouvée',
        403: 'Accès Interdit',
    }[props.status] || 'Erreur Inattendue';
});

const description = computed(() => {
    return {
        503: 'Désolé, nous sommes actuellement en maintenance. Veuillez réessayer plus tard.',
        500: 'Oups, une erreur inattendue s\'est produite sur nos serveurs. Notre équipe technique a été alertée.',
        404: 'Désolé, la page que vous recherchez n\'a pas pu être trouvée. Elle a peut-être été déplacée, supprimée ou n\'a jamais existé.',
        403: 'Désolé, vous ne disposez pas des autorisations nécessaires pour accéder à cette ressource.',
    }[props.status] || 'Une erreur inattendue s\'est produite. Veuillez réessayer plus tard.';
});

const icon = computed(() => {
    return {
        503: ServerCrash,
        500: ServerCrash,
        404: Ghost,
        403: Lock,
    }[props.status] || AlertCircle;
});

const themeColor = computed(() => {
    return {
        503: 'from-amber-500 to-amber-600 shadow-amber-500/30 ring-amber-100 text-amber-50',
        500: 'from-rose-500 to-rose-600 shadow-rose-500/30 ring-rose-100 text-rose-50',
        404: 'from-primary-500 to-primary-600 shadow-primary-500/30 ring-primary-100 text-primary-50',
        403: 'from-danger-500 to-danger-600 shadow-danger-500/30 ring-danger-100 text-danger-50',
    }[props.status] || 'from-secondary-500 to-secondary-600 shadow-secondary-500/30 ring-secondary-100 text-secondary-50';
});

const textColor = computed(() => {
    return {
        503: 'text-amber-600',
        500: 'text-rose-600',
        404: 'text-primary-600',
        403: 'text-danger-600',
    }[props.status] || 'text-secondary-600';
});

const goBack = () => {
    window.history.back();
};
</script>

<template>
    <div class="min-h-screen bg-secondary-50 flex flex-col justify-center items-center px-6 py-12 relative overflow-hidden selection:bg-primary-500 selection:text-white">
        <Head :title="title" />

        <!-- Background Decorations -->
        <div class="absolute inset-0 z-0 pointer-events-none overflow-hidden">
            <!-- Decorative blur blobs -->
            <div 
                class="absolute -top-32 -left-32 w-96 h-96 rounded-full blur-[100px] opacity-20 mix-blend-multiply"
                :class="{
                    'bg-amber-400': status === 503,
                    'bg-rose-400': status === 500,
                    'bg-primary-400': status === 404,
                    'bg-danger-400': status === 403,
                    'bg-secondary-400': ![503,500,404,403].includes(status)
                }"
            ></div>
            <div 
                class="absolute top-1/2 -right-32 w-[500px] h-[500px] rounded-full blur-[120px] opacity-20 mix-blend-multiply"
                :class="{
                    'bg-amber-500': status === 503,
                    'bg-rose-500': status === 500,
                    'bg-primary-500': status === 404,
                    'bg-danger-500': status === 403,
                    'bg-secondary-500': ![503,500,404,403].includes(status)
                }"
            ></div>
        </div>

        <div class="relative z-10 max-w-2xl w-full text-center">
            
            <!-- Massive Error Code and Icon -->
            <div class="mb-10 relative flex flex-col items-center justify-center">
                <div 
                    class="relative z-10 flex items-center justify-center w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-gradient-to-br shadow-xl ring-8 mb-6"
                    :class="themeColor"
                >
                    <component :is="icon" class="w-12 h-12 sm:w-14 sm:h-14" />
                </div>
                
                <!-- Huge Error Code -->
                <h1 class="text-7xl sm:text-8xl lg:text-9xl font-black tracking-tighter drop-shadow-sm mb-2" :class="textColor">
                    {{ status }}
                </h1>
                
                <!-- Title -->
                <h2 class="text-3xl sm:text-4xl font-extrabold text-secondary-900 tracking-tight">
                    {{ title }}
                </h2>
            </div>
            
            <p class="text-lg sm:text-xl text-secondary-600 mb-10 max-w-lg mx-auto leading-relaxed">
                {{ description }}
            </p>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <button 
                    @click="goBack"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl font-semibold text-secondary-700 bg-white border border-secondary-200 hover:bg-secondary-50 hover:text-secondary-900 hover:border-secondary-300 shadow-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-secondary-200 focus:ring-offset-2"
                >
                    <ArrowLeft class="w-5 h-5" />
                    Retour en arrière
                </button>
                
                <Link
                    :href="route('dashboard')"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2"
                    :class="{
                        'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500 hover:shadow-amber-600/30': status === 503,
                        'bg-rose-600 hover:bg-rose-700 focus:ring-rose-500 hover:shadow-rose-600/30': status === 500,
                        'bg-primary-600 hover:bg-primary-700 focus:ring-primary-500 hover:shadow-primary-600/30': status === 404,
                        'bg-danger-600 hover:bg-danger-700 focus:ring-danger-500 hover:shadow-danger-600/30': status === 403,
                        'bg-secondary-800 hover:bg-secondary-900 focus:ring-secondary-800 hover:shadow-secondary-900/30': ![503,500,404,403].includes(status)
                    }"
                >
                    <Home class="w-5 h-5" />
                    Retour à l'accueil
                </Link>
            </div>
            
            <div class="mt-16 text-sm font-medium text-secondary-500">
                <ApplicationLogo class="mx-auto mb-4 h-12 w-auto" />
                <p>&copy; {{ new Date().getFullYear() }} FAVORIX HEALTH, une solution de Favor Service. Tous droits réservés.</p>
            </div>
        </div>
    </div>
</template>
