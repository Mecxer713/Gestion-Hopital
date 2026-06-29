<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Bell, Search, Menu, LogOut, User, ChevronRight, Home, X } from 'lucide-vue-next';

const props = defineProps({
    user: Object,
});

const page = usePage();
const dropdownOpen = ref(false);
const searchOpen = ref(false);
const searchQuery = ref('');
const dropdownRef = ref(null);

// ---- Breadcrumb ----
const routeLabels = {
    'dashboard': 'Tableau de bord',
    'patients.index': 'Patients',
    'patients.create': 'Nouveau patient',
    'patients.edit': 'Modifier patient',
    'consultations.index': 'Consultations',
    'consultations.create': 'Nouvelle consultation',
    'fiches.index': 'Fiches Médicales',
    'ordonnances.index': 'Ordonnances',
    'chambres.index': 'Chambres',
    'hebergements.index': 'Hospitalisations',
    'factures.index': 'Caisse / Factures',
    'agents.index': 'Agents',
    'produits.index': 'Produits / Pharmacie',
    'fournisseurs.index': 'Fournisseurs',
    'commandes.index': 'Commandes',
    'receptions.index': 'Réceptions',
    'rendezvous.index': 'Agenda',
    'platform.hospitals.index': 'Hôpitaux (Tenants)',
    'license.index': 'Licence & Abonnement',
    'audit-logs.index': 'Audit',
    'profile.edit': 'Mon Profil',
};

const breadcrumbs = computed(() => {
    const crumbs = [{ label: 'Accueil', route: 'dashboard', isHome: true }];
    const currentRouteName = page.component;

    // Find current route label from routeLabels
    for (const [routeName, label] of Object.entries(routeLabels)) {
        try {
            if (route().current(routeName) && routeName !== 'dashboard') {
                crumbs.push({ label, isHome: false });
                break;
            }
        } catch (e) { /* ignore */ }
    }
    return crumbs;
});

// ---- Search ----
const handleSearch = () => {
    if (searchQuery.value.trim()) {
        router.get(route('search'), { q: searchQuery.value }, { preserveState: false });
    }
};

const toggleSearch = () => {
    searchOpen.value = !searchOpen.value;
    if (!searchOpen.value) searchQuery.value = '';
};

// ---- Dropdown ----
const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        dropdownOpen.value = false;
    }
};

onMounted(() => document.addEventListener('mousedown', handleClickOutside));
onBeforeUnmount(() => document.removeEventListener('mousedown', handleClickOutside));
</script>

<template>
  <header class="sticky top-0 z-40 flex w-full bg-white/95 backdrop-blur-sm border-b border-secondary-200 shadow-sm">
    <div class="flex flex-grow items-center justify-between px-4 py-3 md:px-6">

      <!-- Left: Hamburger (mobile) + Breadcrumb (desktop) -->
      <div class="flex items-center gap-4">
        <!-- Mobile hamburger -->
        <button class="z-50 block rounded-lg border border-secondary-200 bg-white p-1.5 shadow-sm lg:hidden hover:bg-secondary-50 transition-colors">
          <Menu class="w-5 h-5 text-secondary-600" />
        </button>

        <!-- Mobile logo -->
        <Link class="block flex-shrink-0 lg:hidden" :href="route('dashboard')">
          <div class="h-8 w-8 bg-gradient-to-br from-primary-500 to-primary-700 text-white rounded-lg flex items-center justify-center font-bold shadow-medical">
            M
          </div>
        </Link>

        <!-- Desktop Breadcrumb -->
        <nav class="hidden lg:flex items-center gap-1.5 text-sm" aria-label="Breadcrumb">
          <Link
            :href="route('dashboard')"
            class="flex items-center gap-1 text-secondary-400 hover:text-secondary-700 transition-colors"
          >
            <Home class="w-3.5 h-3.5" />
          </Link>

          <template v-for="(crumb, index) in breadcrumbs.slice(1)" :key="index">
            <ChevronRight class="w-3.5 h-3.5 text-secondary-300" />
            <span class="font-medium text-secondary-700">{{ crumb.label }}</span>
          </template>
        </nav>
      </div>

      <!-- Right: Search + Notifications + User -->
      <div class="flex items-center gap-2">

        <!-- Search (desktop inline) -->
        <div class="hidden sm:flex relative">
          <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 w-0"
            enter-to-class="opacity-100 w-56"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 w-56"
            leave-to-class="opacity-0 w-0"
          >
            <form v-if="searchOpen" @submit.prevent="handleSearch" class="flex items-center">
              <div class="relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                <input
                  v-model="searchQuery"
                  type="text"
                  placeholder="Rechercher..."
                  autofocus
                  class="w-56 bg-secondary-50 border border-secondary-200 rounded-xl pl-9 pr-4 py-2 text-sm text-secondary-900 placeholder-secondary-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all"
                />
                <button type="button" @click="toggleSearch" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-secondary-400 hover:text-secondary-600">
                  <X class="w-3.5 h-3.5" />
                </button>
              </div>
            </form>
          </Transition>

          <button
            v-if="!searchOpen"
            @click="toggleSearch"
            class="flex h-9 w-9 items-center justify-center rounded-xl bg-secondary-50 text-secondary-500 hover:bg-secondary-100 hover:text-secondary-700 transition-all"
            title="Rechercher"
          >
            <Search class="w-4 h-4" />
          </button>
        </div>

        <!-- Notifications -->
        <button
          class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-secondary-50 text-secondary-500 hover:bg-secondary-100 hover:text-secondary-700 transition-all"
          title="Notifications"
        >
          <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-danger-500 ring-2 ring-white animate-pulse-soft"></span>
          <Bell class="w-4 h-4" />
        </button>

        <!-- Divider -->
        <div class="h-6 w-px bg-secondary-200 mx-1"></div>

        <!-- User Dropdown -->
        <div class="relative" ref="dropdownRef">
          <button
            class="flex items-center gap-2.5 pl-1 pr-2 py-1 rounded-xl hover:bg-secondary-50 transition-colors group"
            @click="dropdownOpen = !dropdownOpen"
          >
            <span class="h-8 w-8 rounded-lg bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center text-primary-700 font-bold text-sm ring-2 ring-white shadow-sm">
              {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
            </span>
            <span class="hidden lg:block text-left">
              <span class="block text-sm font-semibold text-secondary-900 leading-tight">{{ user?.name }}</span>
              <span class="block text-xs text-secondary-400">{{ user?.roles?.[0] || 'Utilisateur' }}</span>
            </span>
            <ChevronRight
              class="hidden lg:block w-3.5 h-3.5 text-secondary-400 transition-transform duration-200 group-hover:text-secondary-600"
              :class="dropdownOpen ? 'rotate-90' : ''"
            />
          </button>

          <!-- Dropdown Panel -->
          <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 scale-95 translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 scale-100 translate-y-0"
            leave-to-class="opacity-0 scale-95 translate-y-1"
          >
            <div
              v-if="dropdownOpen"
              class="absolute right-0 mt-2 w-56 origin-top-right rounded-2xl border border-secondary-200 bg-white shadow-soft-lg overflow-hidden"
            >
              <!-- User info header -->
              <div class="px-4 py-3 bg-gradient-to-br from-primary-50 to-white border-b border-secondary-100">
                <p class="text-sm font-semibold text-secondary-900 truncate">{{ user?.name }}</p>
                <p class="text-xs text-secondary-500 truncate">{{ user?.roles?.[0] || 'Utilisateur' }}</p>
              </div>

              <div class="py-1.5">
                <Link
                  :href="route('profile.edit')"
                  @click="dropdownOpen = false"
                  class="flex items-center gap-3 px-4 py-2.5 text-sm text-secondary-700 hover:bg-secondary-50 hover:text-secondary-900 transition-colors"
                >
                  <User class="w-4 h-4 text-secondary-400" />
                  Mon Profil
                </Link>
              </div>

              <div class="border-t border-secondary-100 py-1.5">
                <Link
                  :href="route('logout')"
                  method="post"
                  as="button"
                  @click="dropdownOpen = false"
                  class="flex w-full items-center gap-3 px-4 py-2.5 text-sm text-danger-600 hover:bg-danger-50 transition-colors"
                >
                  <LogOut class="w-4 h-4" />
                  Déconnexion
                </Link>
              </div>
            </div>
          </Transition>
        </div>
      </div>
    </div>
  </header>
</template>
