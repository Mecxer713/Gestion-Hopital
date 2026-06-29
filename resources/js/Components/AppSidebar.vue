<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { 
    LayoutDashboard, 
    Users, 
    FileText, 
    Calendar, 
    Pill, 
    ShoppingCart, 
    BedDouble, 
    CreditCard, 
    UserCog, 
    Truck,
    ChevronDown
} from 'lucide-vue-next';

const page = usePage();
const userRoles = computed(() => page.props.auth.user?.roles || []);
const isAdmin = computed(() => userRoles.value.includes('Admin'));
const isMedecin = computed(() => userRoles.value.includes('Médecin'));
const isInfirmier = computed(() => userRoles.value.includes('Infirmier'));
const isReceptionniste = computed(() => userRoles.value.includes('Réceptionniste'));
const isComptable = computed(() => userRoles.value.includes('Comptable'));

const isExpanded = ref(true);
const isHovered = ref(false);

const navItems = computed(() => {
    const items = [
        { name: 'Tableau de bord', route: 'dashboard', icon: LayoutDashboard },
    ];

    if (isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value || isComptable.value) {
        items.push({ name: 'Patients', route: 'patients.index', icon: Users });
    }

    if (isAdmin.value || isMedecin.value || isInfirmier.value) {
        items.push({ name: 'Consultations', route: 'consultations.index', icon: Calendar });
        items.push({ name: 'Fiches Médicales', route: 'fiches.index', icon: FileText });
        items.push({ name: 'Ordonnances', route: 'ordonnances.index', icon: Pill });
    }

    if (isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value) {
        items.push({ name: 'Chambres', route: 'chambres.index', icon: BedDouble });
        items.push({ name: 'Hospitalisations', route: 'hebergements.index', icon: BedDouble });
    }

    if (isAdmin.value || isComptable.value || isReceptionniste.value) {
        items.push({ name: 'Caisse / Factures', route: 'factures.index', icon: CreditCard });
    }

    if (isAdmin.value) {
        items.push({ name: 'Agents', route: 'agents.index', icon: UserCog });
        items.push({ name: 'Produits / Pharmacie', route: 'produits.index', icon: Pill });
        items.push({ name: 'Fournisseurs', route: 'fournisseurs.index', icon: Truck });
        items.push({ name: 'Commandes (Achats)', route: 'commandes.index', icon: ShoppingCart });
        items.push({ name: 'Réceptions (Entrées)', route: 'receptions.index', icon: Truck });
    }

    return items;
});
</script>

<template>
  <aside
    :class="[
      'fixed mt-16 flex flex-col lg:mt-0 top-0 px-5 left-0 bg-white text-secondary-900 h-screen transition-all duration-300 ease-in-out z-50 border-r border-secondary-200 shadow-sm',
      {
        'lg:w-[290px]': isExpanded || isHovered,
        'lg:w-[90px]': !isExpanded && !isHovered,
      },
    ]"
    @mouseenter="!isExpanded && (isHovered = true)"
    @mouseleave="isHovered = false"
  >
    <!-- Logo area -->
    <div
      :class="[
        'py-8 flex h-24 items-center',
        !isExpanded && !isHovered ? 'lg:justify-center' : 'justify-start',
      ]"
    >
      <Link :href="route('dashboard')" class="flex items-center gap-2">
        <div class="h-10 w-10 bg-primary-600 text-white rounded-xl flex items-center justify-center font-bold text-xl shadow-medical">
          M
        </div>
        <span v-if="isExpanded || isHovered" class="text-2xl font-bold text-secondary-900 tracking-tight">MediCare<span class="text-primary-600">Pro</span></span>
      </Link>
    </div>

    <!-- Nav menu -->
    <div class="flex flex-col overflow-y-auto duration-300 ease-linear scrollbar-hidden">
      <nav class="mb-6">
        <div class="flex flex-col gap-4">
          <div>
            <h2
              :class="[
                'mb-4 text-xs uppercase flex leading-[20px] text-secondary-400 font-semibold',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'justify-start',
              ]"
            >
              <template v-if="isExpanded || isHovered">
                Menu Principal
              </template>
              <span v-else>...</span>
            </h2>
            <ul class="flex flex-col gap-2">
              <li v-for="item in navItems" :key="item.name">
                <Link
                  :href="route(item.route)"
                  :class="[
                    'relative flex items-center gap-3 px-3 py-2.5 font-medium rounded-lg text-sm transition-colors group',
                    route().current(item.route)
                      ? 'bg-primary-50 text-primary-600'
                      : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                    !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
                  ]"
                >
                  <component 
                    :is="item.icon" 
                    :class="[
                        'w-5 h-5 flex-shrink-0',
                        route().current(item.route) ? 'text-primary-600' : 'text-secondary-400 group-hover:text-secondary-600'
                    ]"
                  />
                  </Link>
                
                <Link
                    v-if="$page.props.auth.roles.includes('Admin') || $page.props.auth.roles.includes('Médecin') || $page.props.auth.roles.includes('Réceptionniste')"
                    :href="route('rendezvous.index')"
                    class="flex items-center group rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200"
                    :class="route().current('rendezvous.*') ? 'bg-primary-50 text-primary-700' : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900'"
                >
                    <svg class="mr-3 h-5 w-5 flex-shrink-0 transition-colors duration-200" :class="route().current('rendezvous.*') ? 'text-primary-600' : 'text-secondary-400 group-hover:text-secondary-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Agenda
                </Link>

                <div v-if="$page.props.auth.roles.some(r => ['Admin'].includes(r))" class="pt-4 pb-1">
                  <span
                    v-if="isExpanded || isHovered"
                    class="truncate"
                  >
                    Système
                  </span>
                  <div v-else class="h-px bg-secondary-200 mx-4"></div>
                </div>

                <Link
                    v-if="$page.props.auth.roles.includes('Admin')"
                    :href="route('audit-logs.index')"
                    class="flex items-center group rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-200"
                    :class="route().current('audit-logs.*') ? 'bg-primary-50 text-primary-700' : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900'"
                >
                    <svg class="mr-3 h-5 w-5 flex-shrink-0 transition-colors duration-200" :class="route().current('audit-logs.*') ? 'text-primary-600' : 'text-secondary-400 group-hover:text-secondary-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Audit
                </Link>

                <div v-if="$page.props.auth.roles.some(r => ['Admin', 'Médecin', 'Infirmier'].includes(r))" class="pt-4 pb-1">
                  <span
                    v-if="isExpanded || isHovered"
                    class="truncate"
                  >
                    {{ item.name }}
                  </span>
                </Link>
              </li>
            </ul>
          </div>
        </div>
      </nav>
    </div>
  </aside>
</template>
