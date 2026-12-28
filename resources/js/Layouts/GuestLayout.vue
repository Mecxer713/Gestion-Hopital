<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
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
    <div class="flex min-h-screen bg-secondary-50">
        <!-- Left Side: Image Slider -->
        <div class="relative hidden w-0 flex-1 lg:block overflow-hidden">
            <!-- Slider Images -->
            <div 
                v-for="(slide, index) in slides" 
                :key="index"
                class="absolute inset-0 transition-opacity duration-1000 ease-in-out"
                :class="index === currentSlide ? 'opacity-100 z-10' : 'opacity-0 z-0'"
            >
                <img :src="slide.image" class="absolute inset-0 h-full w-full object-cover" alt="" />
                <div class="absolute inset-0 bg-secondary-900/60 mix-blend-multiply"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-secondary-900 via-secondary-900/60 to-secondary-900/50"></div>
            </div>
            
            <!-- Content overlay -->
            <div class="relative z-20 flex h-full flex-col justify-between p-12 lg:p-24">
                <div>
                    <Link href="/" class="inline-block">
                        <ApplicationLogo variante="logo-inverse" class="h-20 w-auto" />
                    </Link>
                    <p class="mt-5 font-heading text-xs font-semibold tracking-[0.2em] text-white/90">SMART HEALTHCARE. BETTER MANAGEMENT.</p>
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
                <!-- Logo -->
                <div class="mb-10 lg:hidden">
                    <Link href="/" class="inline-block">
                        <ApplicationLogo class="h-16 w-auto" />
                    </Link>
                </div>

                <slot />

                <p class="mt-12 text-center text-xs text-secondary-500">Une solution technologique de Favor Service</p>
            </div>
        </div>
    </div>
</template>
