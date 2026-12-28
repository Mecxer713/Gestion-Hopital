<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';

const slides = [
    {
        image: '/images/slide1.png',
        title: 'La gestion hospitalière de nouvelle génération.',
        description: 'Un système complet, intuitif et sécurisé pour gérer vos patients, consultations et équipes médicales avec une efficacité inégalée.'
    },
    {
        image: '/images/slide2.png',
        title: 'Soins aux patients optimisés.',
        description: 'Accédez instantanément aux dossiers médicaux, coordonnez les équipes de soins et offrez la meilleure expérience possible à vos patients.'
    },
    {
        image: '/images/slide3.png',
        title: 'Technologie médicale avancée.',
        description: 'Bénéficiez d\'outils d\'analyse et de suivi performants pour piloter votre établissement de santé avec précision et sécurité.'
    }
];

const currentSlide = ref(0);
let interval = null;

const nextSlide = () => {
    currentSlide.value = (currentSlide.value + 1) % slides.length;
};

const setSlide = (index) => {
    currentSlide.value = index;
    resetInterval();
};

const resetInterval = () => {
    if (interval) clearInterval(interval);
    interval = setInterval(nextSlide, 5000);
};

onMounted(() => {
    resetInterval();
});

onUnmounted(() => {
    if (interval) clearInterval(interval);
});
</script>

<template>
    <div class="flex min-h-screen bg-gray-50">
        <!-- Left Side: Image Slider -->
        <div class="relative hidden w-0 flex-1 lg:block overflow-hidden">
            <!-- Slider Images -->
            <div 
                v-for="(slide, index) in slides" 
                :key="index"
                class="absolute inset-0 transition-opacity duration-1000 ease-in-out"
                :class="index === currentSlide ? 'opacity-100 z-10' : 'opacity-0 z-0'"
            >
                <img :src="slide.image" class="absolute inset-0 h-full w-full object-cover" alt="Medical Background" />
                <div class="absolute inset-0 bg-primary-900/60 mix-blend-multiply"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-primary-900 via-primary-900/40 to-transparent"></div>
            </div>
            
            <!-- Content overlay -->
            <div class="relative z-20 flex h-full flex-col justify-between p-12 lg:p-24">
                <div>
                    <Link href="/" class="flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white text-primary-600 shadow-xl">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span class="text-3xl font-bold tracking-tight text-white drop-shadow-md">MediCare Pro</span>
                    </Link>
                </div>
                
                <div class="mt-auto max-w-lg mb-12">
                    <transition name="fade" mode="out-in">
                        <div :key="currentSlide" class="transform transition-all duration-500">
                            <h1 class="text-4xl font-bold tracking-tight text-white sm:text-5xl drop-shadow-lg">
                                {{ slides[currentSlide].title }}
                            </h1>
                            <p class="mt-6 text-lg leading-8 text-white/90 drop-shadow">
                                {{ slides[currentSlide].description }}
                            </p>
                        </div>
                    </transition>
                    
                    <!-- Slider Controls -->
                    <div class="mt-10 flex gap-3">
                        <button 
                            v-for="(_, index) in slides" 
                            :key="index"
                            @click="setSlide(index)"
                            class="h-2 rounded-full transition-all duration-300"
                            :class="index === currentSlide ? 'w-10 bg-white' : 'w-2 bg-white/50 hover:bg-white/80'"
                            :aria-label="`Aller au slide ${index + 1}`"
                        ></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Form -->
        <div class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:flex-none lg:px-20 xl:px-24 bg-white">
            <div class="mx-auto w-full max-w-sm lg:w-96">
                <!-- Mobile Logo -->
                <div class="lg:hidden mb-8 text-center">
                    <Link href="/" class="inline-flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary-600 text-white shadow-lg">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span class="text-3xl font-bold tracking-tight text-secondary-900">MediCare Pro</span>
                    </Link>
                </div>

                <slot />
                
            </div>
        </div>
    </div>
</template>
