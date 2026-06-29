<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen">
        <!-- Left Side: Branding & Image -->
        <div class="relative hidden w-0 flex-1 lg:block">
            <div class="absolute inset-0 bg-primary-900 overflow-hidden">
                <!-- Premium CSS Background Pattern instead of external image -->
                <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-primary-800 opacity-50 blur-3xl"></div>
                <div class="absolute bottom-0 right-0 w-[40rem] h-[40rem] rounded-full bg-primary-800 opacity-40 blur-3xl translate-x-1/3 translate-y-1/3"></div>
                <div class="absolute top-1/2 left-1/2 w-[30rem] h-[30rem] rounded-full bg-primary-700 opacity-20 blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
                
                <!-- Grid Pattern Overlay -->
                <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCI+CjxwYXRoIGQ9Ik0wIDBoNDB2NDBIMHoiIGZpbGw9Im5vbmUiLz4KPHBhdGggZD0iTTAgMTBoNDBNMTAgMHY0ME0wIDIwaDQwTTIwIDB2NDBNMCAzMGg0ME0zMCAwdjQwIiBzdHJva2U9InJnYmEoMjU1LDI1NSwyNTUsMC4wNSkiIHN0cm9rZS13aWR0aD0iMSIvPgo8L3N2Zz4=')] opacity-30"></div>
            </div>
            
            <div class="relative flex h-full flex-col justify-between p-12 lg:p-24">
                <div>
                    <Link href="/" class="flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white text-primary-600 shadow-xl">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span class="text-3xl font-bold tracking-tight text-white">MediCare Pro</span>
                    </Link>
                </div>
                
                <div class="mt-auto max-w-lg">
                    <h1 class="text-4xl font-bold tracking-tight text-white sm:text-5xl">
                        La gestion hospitalière de nouvelle génération.
                    </h1>
                    <p class="mt-6 text-lg leading-8 text-primary-100">
                        Un système complet, intuitif et sécurisé pour gérer vos patients, consultations et équipes médicales avec une efficacité inégalée.
                    </p>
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
