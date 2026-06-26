<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
</script>

<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 text-gray-800 dark:text-gray-200">
        <!-- Sidebar Navigation -->
        <nav class="fixed inset-y-0 left-0 w-64 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 z-10 hidden md:block transition-all duration-300">
            <div class="flex items-center justify-center h-16 border-b border-gray-200 dark:border-gray-700">
                <Link :href="route('dashboard')" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-bold shadow-lg">
                        GH
                    </div>
                    <span class="text-xl font-extrabold bg-clip-text text-transparent bg-gradient-to-r from-indigo-500 to-purple-600">
                        Gestion Hôpital
                    </span>
                </Link>
            </div>
            
            <div class="p-4 space-y-2 overflow-y-auto h-[calc(100vh-4rem)]">
                <NavLink :href="route('dashboard')" :active="route().current('dashboard')">
                    Tableau de bord
                </NavLink>
                <div class="pt-4 pb-2">
                    <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Gestion Médicale
                    </p>
                </div>
                <NavLink :href="route('patients.index')" :active="route().current('patients.*')">
                    Patients
                </NavLink>
                <NavLink :href="route('consultations.index')" :active="route().current('consultations.*')">
                    Consultations
                </NavLink>
                <NavLink :href="route('fiches.index')" :active="route().current('fiches.*')">
                    Fiches Médicales
                </NavLink>
                <NavLink :href="route('ordonnances.index')" :active="route().current('ordonnances.*')">
                    Ordonnances
                </NavLink>

                <div class="pt-4 pb-2">
                    <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Pharmacie & Stocks
                    </p>
                </div>
                <NavLink :href="route('produits.index')" :active="route().current('produits.*')">
                    Produits
                </NavLink>
                <NavLink :href="route('commandes.index')" :active="route().current('commandes.*')">
                    Commandes
                </NavLink>
                
                <div class="pt-4 pb-2">
                    <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Personnel
                    </p>
                </div>
                <NavLink :href="route('agents.index')" :active="route().current('agents.*')">
                    Agents
                </NavLink>
            </div>
        </nav>

        <!-- Main Content Area -->
        <div class="md:pl-64 flex flex-col min-h-screen">
            <!-- Top Header -->
            <header class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-md border-b border-gray-200 dark:border-gray-700 sticky top-0 z-20">
                <div class="flex items-center justify-between h-16 px-4 sm:px-6 lg:px-8">
                    
                    <!-- Mobile menu button -->
                    <div class="-mr-2 flex items-center md:hidden">
                        <button
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out"
                        >
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path
                                    :class="{
                                        hidden: showingNavigationDropdown,
                                        'inline-flex': !showingNavigationDropdown,
                                    }"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16"
                                />
                                <path
                                    :class="{
                                        hidden: !showingNavigationDropdown,
                                        'inline-flex': showingNavigationDropdown,
                                    }"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <!-- Right Side Dropdown -->
                    <div class="flex-1 flex justify-end">
                        <div class="ml-3 relative">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <span class="inline-flex rounded-md">
                                        <button
                                            type="button"
                                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150"
                                        >
                                            <div class="h-8 w-8 rounded-full bg-gradient-to-r from-cyan-400 to-indigo-500 flex items-center justify-center text-white font-bold mr-2">
                                                {{ $page.props.auth.user.name.charAt(0) }}
                                            </div>
                                            {{ $page.props.auth.user.name }}

                                            <svg
                                                class="ml-2 -mr-0.5 h-4 w-4"
                                                xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 20 20"
                                                fill="currentColor"
                                            >
                                                <path
                                                    fill-rule="evenodd"
                                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                    clip-rule="evenodd"
                                                />
                                            </svg>
                                        </button>
                                    </span>
                                </template>

                                <template #content>
                                    <DropdownLink :href="route('profile.edit')"> Profile </DropdownLink>
                                    <DropdownLink :href="route('logout')" method="post" as="button">
                                        Déconnexion
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-6">
                <!-- Page Heading -->
                <header class="mb-6" v-if="$slots.header">
                    <slot name="header" />
                </header>
                <div class="max-w-7xl mx-auto">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
