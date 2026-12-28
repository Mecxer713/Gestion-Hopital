<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const userRoles = computed(() => page.props.auth.user?.roles || []);
const isAdmin = computed(() => userRoles.value.includes('Admin'));
const isMedecin = computed(() => userRoles.value.includes('Médecin'));
const isInfirmier = computed(() => userRoles.value.includes('Infirmier'));
const isReceptionniste = computed(() => userRoles.value.includes('Réceptionniste'));
const isComptable = computed(() => userRoles.value.includes('Comptable'));

const navItems = computed(() => {
    const items = [
        { name: 'Tableau de bord', route: 'dashboard', icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6' },
    ];

    // Accueil Patients
    if (isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value || isComptable.value) {
        items.push({ name: 'Patients', route: 'patients.index', icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z' });
    }

    // Médical
    if (isAdmin.value || isMedecin.value || isInfirmier.value) {
        items.push({ name: 'Consultations', route: 'consultations.index', icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01' });
        items.push({ name: 'Fiches Médicales', route: 'fiches.index', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' });
        items.push({ name: 'Ordonnances', route: 'ordonnances.index', icon: 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z' });
    }

    // Hébergement
    if (isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value) {
        items.push({ name: 'Chambres', route: 'chambres.index', icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4' });
        items.push({ name: 'Hospitalisations', route: 'hebergements.index', icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6' });
    }

    // Finances
    if (isAdmin.value || isComptable.value || isReceptionniste.value) {
        items.push({ name: 'Caisse / Factures', route: 'factures.index', icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z' });
    }

    // Pharmacie & Admin
    if (isAdmin.value) {
        items.push({ name: 'Agents', route: 'agents.index', icon: 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z' });
        items.push({ name: 'Produits / Pharmacie', route: 'produits.index', icon: 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10' });
        items.push({ name: 'Fournisseurs', route: 'fournisseurs.index', icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z' });
        items.push({ name: 'Commandes (Achats)', route: 'commandes.index', icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01' });
        items.push({ name: 'Réceptions (Entrées)', route: 'receptions.index', icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' });
    }

    return items;
});
</script>

<template>
    <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-secondary-200 shadow-soft transition-transform duration-300">
        <!-- Logo -->
        <div class="flex items-center justify-center h-20 border-b border-secondary-100 bg-white">
            <Link :href="route('dashboard')" class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-primary-600 shadow-md rounded-xl flex items-center justify-center text-white font-bold">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <span class="text-2xl font-bold tracking-tight text-secondary-900">MediCare<span class="text-primary-600">Pro</span></span>
            </Link>
        </div>

        <!-- Navigation -->
        <nav class="p-4 space-y-1">
            <Link
                v-for="item in navItems"
                :key="item.name"
                :href="route(item.route)"
                :class="[
                    route().current(item.route) ? 'bg-primary-50 text-primary-600' : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                    'group flex items-center px-3 py-2.5 text-sm font-medium rounded-xl transition-all duration-200'
                ]"
            >
                <svg
                    :class="[
                        route().current(item.route) ? 'text-primary-500' : 'text-secondary-400 group-hover:text-secondary-500',
                        'mr-3 flex-shrink-0 h-5 w-5 transition-colors duration-200'
                    ]"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                </svg>
                {{ item.name }}
            </Link>
        </nav>
    </aside>
</template>
