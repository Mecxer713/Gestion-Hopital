<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, inject } from 'vue';
import { useI18n } from 'vue-i18n';
import { icones } from '@/icones';
import { 
    LayoutDashboard, 
    Users, 
    FileText, 
    Calendar, 
    Pill, 
    FlaskConical,
    ShoppingCart, 
    BedDouble, 
    CreditCard, 
    UserCog, 
    Truck,
    KeyRound,
    Building2,
    ClipboardList,
    ShieldCheck,
    ChevronLeft,
    ChevronRight,
    UserCheck,
    Settings,
    Wallet,
    Tags,
    Handshake,
    PackageCheck,
    CalendarClock,
    ChartColumn
} from 'lucide-vue-next';

const page = usePage();
const { t, locale } = useI18n({ useScope: 'global' });
const userRoles = computed(() => page.props.auth.user?.roles || []);
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => userRoles.value.includes('Admin'));
const isMedecin = computed(() => userRoles.value.includes('Médecin'));
const isInfirmier = computed(() => userRoles.value.includes('Infirmier'));
const isReceptionniste = computed(() => userRoles.value.includes('Réceptionniste'));
const isComptable = computed(() => userRoles.value.includes('Comptable'));
const isPharmacien = computed(() => userRoles.value.includes('Pharmacien'));
const isSuperAdmin = computed(() => userRoles.value.includes('SuperAdmin'));

const isExpanded = ref(true);
const isHovered = ref(false);

const requestTenantSelection = inject('requestTenantSelection');

const handleMenuClick = (e, item) => {
    const routeName = item.route;
    // Routes qui n'ont pas besoin de contexte hôpital
    const exemptedRoutes = ['dashboard', 'settings', 'platform', 'license', 'audit-logs'];
    
    const requiresTenant = !exemptedRoutes.some(r => routeName.startsWith(r));

    if (requiresTenant && isSuperAdmin.value && !page.props.auth.tenant?.selected_id) {
        e.preventDefault();
        requestTenantSelection(route(item.route));
    }
};

const isVisible = computed(() => isExpanded.value || isHovered.value);

const showAgenda = computed(() =>
    userRoles.value.some(r => ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste'].includes(r))
);
const showSystem = computed(() =>
    userRoles.value.some(r => ['SuperAdmin', 'Admin'].includes(r))
);
const showUsers = computed(() =>
    userRoles.value.some(r => ['SuperAdmin', 'Admin'].includes(r))
);

const menuCategories = computed(() => {
    const _lang = locale.value;
    const categories = [];

    // 1. Général
    categories.push({
        name: t('nav.categories.general'),
        items: [
            { name: t('nav.items.dashboard'), route: 'dashboard', icon: LayoutDashboard, color: 'text-primary-500' }
        ]
    });

    // 2. Médical
    const medicalItems = [];
    if (isSuperAdmin.value || isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value || isComptable.value) {
        medicalItems.push({ name: t('nav.items.patients'), route: 'patients.index', icon: Users, color: 'text-emerald-500' });
    }
    if (isSuperAdmin.value || isAdmin.value || isMedecin.value || isInfirmier.value) {
        medicalItems.push({ name: t('nav.items.consultations'), route: 'consultations.index', icon: Calendar, color: 'text-blue-500' });
        medicalItems.push({ name: t('nav.items.medical_files'), route: 'fiches.index', icon: FileText, color: 'text-indigo-500' });
        medicalItems.push({ name: t('nav.items.prescriptions'), route: 'ordonnances.index', icon: Pill, color: 'text-violet-500' });
        medicalItems.push({ name: t('nav.items.laboratory'), route: 'labo.index', icon: FlaskConical, color: 'text-fuchsia-500' });
    }
    if (showAgenda.value) {
        medicalItems.push({ name: t('nav.items.appointments'), route: 'rendezvous.index', icon: Calendar, color: 'text-blue-500' });
    }
    if (showAgenda.value || isPharmacien.value) {
        medicalItems.push({ name: t('nav.items.duty'), route: 'gardes.index', icon: CalendarClock, color: 'text-blue-500' });
    }
    if (medicalItems.length > 0) {
        categories.push({ name: t('nav.categories.medical'), items: medicalItems });
    }

    // 3. Hospitalisation
    const hospItems = [];
    if (isSuperAdmin.value || isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value) {
        hospItems.push({ name: t('nav.items.rooms'), route: 'chambres.index', icon: BedDouble, color: 'text-cyan-500' });
        hospItems.push({ name: t('nav.items.hospitalizations'), route: 'hebergements.index', icon: BedDouble, color: 'text-teal-500' });
    }
    if (hospItems.length > 0) {
        categories.push({ name: t('nav.categories.hospitalization'), items: hospItems });
    }

    // 4. Administration & Stocks
    const adminItems = [];
    if (isSuperAdmin.value || isAdmin.value || isComptable.value || isReceptionniste.value) {
        adminItems.push({ name: t('nav.items.billing'), route: 'factures.index', icon: CreditCard, color: 'text-amber-500' });
        adminItems.push({ name: t('nav.items.cash'), route: 'caisse.index', icon: Wallet, color: 'text-amber-500' });
    }
    if (isSuperAdmin.value || isAdmin.value || isComptable.value) {
        adminItems.push({ name: t('nav.items.tariffs'), route: 'tarifs.index', icon: Tags, color: 'text-amber-500' });
        adminItems.push({ name: t('nav.items.companies'), route: 'entreprises.index', icon: Handshake, color: 'text-amber-500' });
        adminItems.push({ name: t('nav.items.reports'), route: 'rapports.index', icon: ChartColumn, color: 'text-amber-500' });
    }
    if (isSuperAdmin.value || isAdmin.value) {
        adminItems.push({ name: t('nav.items.staff'), route: 'agents.index', icon: UserCog, color: 'text-orange-500' });
    }
    if (isSuperAdmin.value || isAdmin.value || isPharmacien.value) {
        adminItems.push({ name: t('nav.items.dispensing'), route: 'delivrances.index', icon: PackageCheck, color: 'text-rose-500' });
        adminItems.push({ name: t('nav.items.pharmacy'), route: 'produits.index', icon: Pill, color: 'text-rose-500' });
        adminItems.push({ name: t('nav.items.suppliers'), route: 'fournisseurs.index', icon: Truck, color: 'text-secondary-500' });
        adminItems.push({ name: t('nav.items.purchases'), route: 'commandes.index', icon: ShoppingCart, color: 'text-secondary-500' });
        adminItems.push({ name: t('nav.items.receptions'), route: 'receptions.index', icon: ClipboardList, color: 'text-secondary-500' });
    }
    if (adminItems.length > 0) {
        categories.push({ name: t('nav.categories.administration'), items: adminItems });
    }

    // 5. Système
    const systemItems = [];
    if (showSystem.value) {
        systemItems.push({ name: t('nav.items.settings'), route: 'settings.index', icon: Settings, color: 'text-primary-500' });
        if (isSuperAdmin.value) {
            systemItems.push({ name: t('nav.items.hospitals'), route: 'platform.hospitals.index', icon: Building2, color: 'text-primary-500' });
            systemItems.push({ name: t('nav.items.licenses_admin', 'Gestion des Licences'), route: 'platform.licenses.index', icon: KeyRound, color: 'text-primary-500' });
        }
        systemItems.push({ name: t('nav.items.subscription'), route: 'license.index', icon: KeyRound, color: 'text-primary-500' });
        if (showUsers.value) {
            systemItems.push({ name: t('nav.items.users'), route: 'platform.users.index', icon: UserCheck, color: 'text-primary-500' });
        }
        if (isSuperAdmin.value || isAdmin.value) {
            systemItems.push({ name: t('nav.items.audit'), route: 'audit-logs.index', icon: ShieldCheck, color: 'text-primary-500' });
        }
    }
    if (systemItems.length > 0) {
        categories.push({ name: t('nav.categories.system'), items: systemItems });
    }

    // Entrées déclarées par les modules (app/Modules/Module.php).
    for (const entree of page.props.menu || []) {
        const nom = t(`nav.categories.${entree.section}`);
        let categorie = categories.find((c) => c.name === nom);
        if (!categorie) categories.push((categorie = { name: nom, items: [] }));
        categorie.items.push({ name: t(`nav.items.${entree.nom}`), route: entree.route, icon: icones[entree.icone], color: entree.couleur });
    }

    return categories;
});
</script>

<template>
  <aside
    :class="[
      'fixed mt-16 flex flex-col lg:mt-0 top-0 left-0 bg-white text-secondary-900 h-screen transition-all duration-300 ease-in-out z-50 border-r border-secondary-200 shadow-sm',
      {
        'lg:w-[272px]': isExpanded || isHovered,
        'lg:w-[72px]': !isExpanded && !isHovered,
      },
    ]"
    @mouseenter="!isExpanded && (isHovered = true)"
    @mouseleave="isHovered = false"
  >
    <!-- Logo area -->
    <div
      :class="[
        'flex h-16 items-center border-b border-secondary-100 px-4 flex-shrink-0',
        !isExpanded && !isHovered ? 'lg:justify-center' : 'justify-between',
      ]"
    >
      <Link :href="route('dashboard')" class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 flex-shrink-0 bg-gradient-to-br from-primary-500 to-primary-700 text-white rounded-xl flex items-center justify-center font-bold text-lg shadow-medical">
          M
        </div>
        <Transition
          enter-active-class="transition-all duration-200 ease-out"
          enter-from-class="opacity-0 -translate-x-2"
          enter-to-class="opacity-100 translate-x-0"
          leave-active-class="transition-all duration-150 ease-in"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <span v-if="isVisible" class="text-xl font-bold text-secondary-900 tracking-tight whitespace-nowrap overflow-hidden">
            Medicare<span class="text-primary-600">Pro</span>
          </span>
        </Transition>
      </Link>

      <!-- Toggle button -->
      <button
        v-if="isExpanded"
        @click="isExpanded = false"
        class="hidden lg:flex items-center justify-center h-7 w-7 rounded-lg border border-secondary-200 text-secondary-400 hover:text-secondary-700 hover:bg-secondary-50 transition-colors flex-shrink-0"
        title="Réduire"
      >
        <ChevronLeft class="w-4 h-4" />
      </button>
    </div>

    <!-- Expand button when collapsed -->
    <div
      v-if="!isExpanded && !isHovered"
      class="hidden lg:flex justify-center py-2 border-b border-secondary-100"
    >
      <button
        @click="isExpanded = true"
        class="flex items-center justify-center h-7 w-7 rounded-lg border border-secondary-200 text-secondary-400 hover:text-secondary-700 hover:bg-secondary-50 transition-colors"
        title="Développer"
      >
        <ChevronRight class="w-4 h-4" />
      </button>
    </div>

    <!-- Nav menu -->
    <div class="flex-1 flex flex-col overflow-y-auto overflow-x-hidden py-4 px-3 gap-1 scrollbar-thin">
      
      <!-- Dynamic Categories -->
      <div v-for="(category, idx) in menuCategories" :key="idx" :class="{'mt-4': idx > 0}">
        <p v-if="isVisible" class="px-2 mb-2 text-[10px] uppercase font-bold tracking-widest text-secondary-400">
          {{ category.name }}
        </p>
        <div v-else class="flex justify-center mb-2">
          <div class="w-6 h-px bg-secondary-200"></div>
        </div>

        <ul class="flex flex-col gap-0.5">
          <li v-for="item in category.items" :key="item.name" class="relative group/item">
            <Link
              :href="route(item.route)"
              @click="(e) => handleMenuClick(e, item)"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current(item.route.replace('.index', '.*').replace('dashboard', 'dashboard'))
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <!-- Active indicator bar -->
              <span
                v-if="route().current(item.route.replace('.index', '.*').replace('dashboard', 'dashboard'))"
                class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"
              ></span>
              
              <component 
                :is="item.icon" 
                :class="[
                    'w-[18px] h-[18px] flex-shrink-0 transition-colors duration-200',
                    route().current(item.route.replace('.index', '.*').replace('dashboard', 'dashboard')) ? item.color : 'text-secondary-400 group-hover/item:text-secondary-600'
                ]"
              />
              <Transition
                enter-active-class="transition-all duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-all duration-100"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
              >
                <span v-if="isVisible" class="truncate">{{ item.name }}</span>
              </Transition>
            </Link>

            <!-- Tooltip when collapsed -->
            <div
              v-if="!isExpanded && !isHovered"
              class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50"
            >
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">
                {{ item.name }}
              </div>
            </div>
          </li>
        </ul>
      </div>
    </div>

    <!-- Footer: Hospital Logo + User Info -->
    <div class="flex-shrink-0 border-t border-secondary-100 p-3 space-y-2">
      <!-- Hospital logo (si lié à un hôpital et sidebar étendue) -->
      <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100">
        <div
          v-if="isVisible && user?.proprietaite"
          class="flex items-center gap-2 px-2 py-1.5 rounded-xl bg-secondary-50 border border-secondary-100"
        >
          <img
            v-if="user.proprietaite.logo && user.proprietaite.logo !== 'default.png'"
            :src="'/storage/' + user.proprietaite.logo"
            class="h-6 w-6 rounded-md object-contain"
            :alt="user.proprietaite.nom_firme"
          />
          <div v-else class="h-6 w-6 rounded-md bg-primary-100 flex items-center justify-center">
            <Building2 class="w-3.5 h-3.5 text-primary-600" />
          </div>
          <span class="text-xs font-semibold text-secondary-600 truncate">{{ user.proprietaite.nom_firme }}</span>
        </div>
      </Transition>

      <!-- User link -->
      <Link
        :href="route('profile.edit')"
        :class="[
          'flex items-center gap-3 p-2 rounded-xl hover:bg-secondary-50 transition-colors group',
          !isExpanded && !isHovered ? 'lg:justify-center' : ''
        ]"
      >
        <div class="flex-shrink-0 h-8 w-8 rounded-lg bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center text-primary-700 font-bold text-sm ring-2 ring-white shadow-sm overflow-hidden">
          <img
            v-if="user?.avatar_url && !user?.avatar_url?.startsWith('data:')"
            :src="user.avatar_url"
            class="h-full w-full object-cover"
            alt="avatar"
          />
          <span v-else>{{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}</span>
        </div>
        <Transition
          enter-active-class="transition-all duration-200"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
        >
          <div v-if="isVisible" class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-secondary-900 truncate">{{ user?.name }}</p>
            <p class="text-xs text-secondary-400 truncate">{{ user?.roles?.[0] || 'Utilisateur' }}</p>
          </div>
        </Transition>
      </Link>
    </div>
  </aside>
</template>
