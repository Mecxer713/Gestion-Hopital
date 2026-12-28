<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { Search, Menu, LogOut, User, ChevronRight, Home, X, Moon, Sun, Globe, Building, Building2 } from 'lucide-vue-next';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import NotificationCenter from '@/Components/NotificationCenter.vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    user: Object,
    menuOuvert: Boolean,
});

defineEmits(['menu']);

const page = usePage();
const dropdownOpen = ref(false);
const searchOpen = ref(false);
const searchQuery = ref('');
const dropdownRef = ref(null);
const langDropdownRef = ref(null);
const langDropdownOpen = ref(false);
const tenantDropdownRef = ref(null);
const tenantDropdownOpen = ref(false);

const currentHospitalName = computed(() => {
    const selectedId = page.props.auth.tenant?.selected_id;
    if (!selectedId) return t('tenant.global_context');
    const hospital = page.props.auth.tenant?.hospitals?.find(h => h.id === selectedId);
    return hospital ? hospital.nom_firme : 'Inconnu';
});

const switchTenant = (id) => {
    tenantDropdownOpen.value = false;
    router.post(route('platform.tenant.switch'), { hospital_id: id }, { preserveScroll: true });
};

const { locale, t } = useI18n({ useScope: 'global' });

const setLocale = (lang) => {
    locale.value = lang;
    localStorage.setItem('locale', lang);
    langDropdownOpen.value = false;
};

// ---- Dark Mode ----
const isDark = ref(false);

onMounted(() => {
    if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        isDark.value = true;
        document.documentElement.classList.add('dark');
    }
});

const toggleDarkMode = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    }
};

// ---- Breadcrumb ----
const routeLabels = {
    'dashboard': 'nav.items.dashboard',
    'patients.index': 'nav.items.patients',
    'consultations.index': 'nav.items.consultations',
    'fiches.index': 'nav.items.medical_files',
    'ordonnances.index': 'nav.items.prescriptions',
    'chambres.index': 'nav.items.rooms',
    'hebergements.index': 'nav.items.hospitalizations',
    'factures.index': 'nav.items.billing',
    'agents.index': 'nav.items.staff',
    'produits.index': 'nav.items.pharmacy',
    'fournisseurs.index': 'nav.items.suppliers',
    'commandes.index': 'nav.items.purchases',
    'receptions.index': 'nav.items.receptions',
    'rendezvous.index': 'nav.items.appointments',
    'platform.hospitals.index': 'nav.items.hospitals',
    'platform.users.index': 'nav.items.users',
    'license.index': 'nav.items.subscription',
    'audit-logs.index': 'nav.items.audit',
    'profile.edit': 'header.profile',
};

const breadcrumbs = computed(() => {
    const crumbs = [{ label: t('nav.categories.general'), route: 'dashboard', isHome: true }];
    
    for (const [routeName, key] of Object.entries(routeLabels)) {
        try {
            if (route().current(routeName) && routeName !== 'dashboard') {
                crumbs.push({ label: t(key), isHome: false });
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
    if (langDropdownRef.value && !langDropdownRef.value.contains(event.target)) {
        langDropdownOpen.value = false;
    }
    if (tenantDropdownRef.value && !tenantDropdownRef.value.contains(event.target)) {
        tenantDropdownOpen.value = false;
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
        <button type="button" :aria-label="t('header.menu')" :aria-expanded="menuOuvert" @click="$emit('menu')" class="z-50 block rounded-lg border border-secondary-200 bg-white p-1.5 shadow-sm lg:hidden hover:bg-secondary-50 transition-colors">
          <X v-if="menuOuvert" class="w-5 h-5 text-secondary-600" />
          <Menu v-else class="w-5 h-5 text-secondary-600" />
        </button>

        <!-- Mobile logo -->
        <Link class="block flex-shrink-0 lg:hidden" :href="route('dashboard')">
          <ApplicationLogo variante="symbole" class="h-9 w-9 sm:hidden" />
          <ApplicationLogo class="hidden h-9 w-auto sm:block" />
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

      <!-- Global Search -->
      <div class="flex-1 max-w-lg hidden md:block ml-4">
          <div class="relative group">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <Search class="h-4 w-4 text-secondary-400 group-focus-within:text-primary-500 transition-colors" />
              </div>
              <input
                  type="text"
                  :placeholder="t('header.search_placeholder')"
                  class="block w-full pl-10 pr-3 py-2 border border-secondary-200 rounded-xl leading-5 bg-secondary-50 text-secondary-900 placeholder-secondary-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 sm:text-sm transition-all shadow-sm"
              >
              <div class="absolute inset-y-0 right-0 pr-2 flex items-center pointer-events-none">
                  <kbd class="hidden sm:inline-flex items-center border border-secondary-200 rounded px-2 text-xs font-sans font-medium text-secondary-400 bg-white">Ctrl K</kbd>
              </div>
          </div>
      </div>

      <!-- Right: Notifications + User -->
      <div class="flex items-center gap-3">

        <!-- Tenant Selector for SuperAdmin -->
        <div v-if="page.props.auth.user?.is_super_admin" class="relative hidden sm:block" ref="tenantDropdownRef">
            <button
                @click="tenantDropdownOpen = !tenantDropdownOpen"
                class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-secondary-200 bg-white hover:bg-secondary-50 transition-colors shadow-sm"
                :title="t('tenant.select_context')"
            >
                <Building class="w-4 h-4 text-secondary-500" />
                <span class="text-sm font-medium text-secondary-700 max-w-[150px] truncate">
                    {{ currentHospitalName }}
                </span>
                <ChevronRight class="w-3.5 h-3.5 text-secondary-400 transition-transform duration-200" :class="tenantDropdownOpen ? 'rotate-90' : ''" />
            </button>
            
            <Transition
                enter-active-class="transition-all duration-200 ease-out"
                enter-from-class="opacity-0 scale-95 translate-y-1"
                enter-to-class="opacity-100 scale-100 translate-y-0"
                leave-active-class="transition-all duration-150 ease-in"
                leave-from-class="opacity-100 scale-100 translate-y-0"
                leave-to-class="opacity-0 scale-95 translate-y-1"
            >
                <div
                    v-if="tenantDropdownOpen"
                    class="absolute right-0 mt-2 w-64 origin-top-right rounded-2xl border border-secondary-200 bg-white shadow-soft-lg overflow-hidden max-h-96 overflow-y-auto scrollbar-thin"
                >
                    <div class="px-4 py-2 border-b border-secondary-100 bg-secondary-50 flex justify-between items-center">
                        <span class="text-xs font-bold text-secondary-500 uppercase tracking-wider">{{ t('tenant.select_context') }}</span>
                        <button 
                            v-if="page.props.auth.tenant?.selected_id"
                            @click.stop="switchTenant(null)"
                            class="text-xs text-danger-500 hover:text-danger-700 font-semibold"
                        >
                            {{ t('tenant.detach') }}
                        </button>
                    </div>
                    <div class="py-1">
                        <button
                            v-for="hospital in page.props.auth.tenant?.hospitals || []"
                            :key="hospital.id"
                            @click="switchTenant(hospital.id)"
                            class="flex w-full items-center gap-3 px-4 py-2 text-sm text-left transition-colors"
                            :class="hospital.id === page.props.auth.tenant?.selected_id ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-secondary-700 hover:bg-secondary-50'"
                        >
                            <Building2 class="w-4 h-4 flex-shrink-0" :class="hospital.id === page.props.auth.tenant?.selected_id ? 'text-primary-500' : 'text-secondary-400'" />
                            <span class="truncate">{{ hospital.nom_firme }}</span>
                        </button>
                        
                        <div v-if="!(page.props.auth.tenant?.hospitals?.length > 0)" class="px-4 py-3 text-sm text-secondary-500 text-center">
                            {{ t('tenant.no_hospital_available') }}
                        </div>
                    </div>
                </div>
            </Transition>
        </div>

        <!-- Notifications -->
        <NotificationCenter />

        <!-- Language Dropdown -->
        <div class="relative" ref="langDropdownRef">
            <button
                @click="langDropdownOpen = !langDropdownOpen"
                class="p-2 rounded-xl text-secondary-500 hover:bg-secondary-50 transition-colors flex items-center gap-1"
                :title="t('header.language')"
            >
                <Globe class="w-5 h-5" />
                <span class="text-xs font-semibold uppercase">{{ locale }}</span>
            </button>
            <Transition
                enter-active-class="transition-all duration-200 ease-out"
                enter-from-class="opacity-0 scale-95 translate-y-1"
                enter-to-class="opacity-100 scale-100 translate-y-0"
                leave-active-class="transition-all duration-150 ease-in"
                leave-from-class="opacity-100 scale-100 translate-y-0"
                leave-to-class="opacity-0 scale-95 translate-y-1"
            >
                <div
                    v-if="langDropdownOpen"
                    class="absolute right-0 mt-2 w-32 origin-top-right rounded-2xl border border-secondary-200 bg-white shadow-soft-lg overflow-hidden"
                >
                    <div class="py-1.5">
                        <button
                            @click="setLocale('fr')"
                            class="flex w-full items-center px-4 py-2 text-sm text-secondary-700 hover:bg-secondary-50 transition-colors"
                            :class="{'bg-primary-50 text-primary-700 font-semibold': locale === 'fr'}"
                        >
                            {{ t('header.languages.fr') }}
                        </button>
                        <button
                            @click="setLocale('en')"
                            class="flex w-full items-center px-4 py-2 text-sm text-secondary-700 hover:bg-secondary-50 transition-colors"
                            :class="{'bg-primary-50 text-primary-700 font-semibold': locale === 'en'}"
                        >
                            {{ t('header.languages.en') }}
                        </button>
                    </div>
                </div>
            </Transition>
        </div>

        <!-- Dark Mode Toggle -->
        <button
          @click="toggleDarkMode"
          class="p-2 rounded-xl text-secondary-500 hover:bg-secondary-50 transition-colors"
          :title="isDark ? t('header.light_mode') : t('header.dark_mode')"
        >
          <Sun v-if="isDark" class="w-5 h-5" />
          <Moon v-else class="w-5 h-5" />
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
                  {{ t('header.profile') }}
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
                  {{ t('header.logout') }}
                </Link>
              </div>
            </div>
          </Transition>
        </div>
      </div>
    </div>
  </header>
</template>
