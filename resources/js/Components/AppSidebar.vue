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
    KeyRound,
    Building2,
    ClipboardList,
    ShieldCheck,
    ChevronLeft,
    ChevronRight,
    UserCheck,
    Settings
} from 'lucide-vue-next';

const page = usePage();
const userRoles = computed(() => page.props.auth.user?.roles || []);
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => userRoles.value.includes('Admin'));
const isMedecin = computed(() => userRoles.value.includes('Médecin'));
const isInfirmier = computed(() => userRoles.value.includes('Infirmier'));
const isReceptionniste = computed(() => userRoles.value.includes('Réceptionniste'));
const isComptable = computed(() => userRoles.value.includes('Comptable'));
const isSuperAdmin = computed(() => userRoles.value.includes('SuperAdmin'));

const isExpanded = ref(true);
const isHovered = ref(false);

const isVisible = computed(() => isExpanded.value || isHovered.value);

const navItems = computed(() => {
    const items = [
        { name: 'Tableau de bord', route: 'dashboard', icon: LayoutDashboard, color: 'text-primary-500' },
    ];

    if (isSuperAdmin.value || isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value || isComptable.value) {
        items.push({ name: 'Patients', route: 'patients.index', icon: Users, color: 'text-emerald-500' });
    }

    if (isSuperAdmin.value || isAdmin.value || isMedecin.value || isInfirmier.value) {
        items.push({ name: 'Consultations', route: 'consultations.index', icon: Calendar, color: 'text-blue-500' });
        items.push({ name: 'Fiches Médicales', route: 'fiches.index', icon: FileText, color: 'text-indigo-500' });
        items.push({ name: 'Ordonnances', route: 'ordonnances.index', icon: Pill, color: 'text-violet-500' });
    }

    if (isSuperAdmin.value || isAdmin.value || isMedecin.value || isInfirmier.value || isReceptionniste.value) {
        items.push({ name: 'Chambres', route: 'chambres.index', icon: BedDouble, color: 'text-cyan-500' });
        items.push({ name: 'Hospitalisations', route: 'hebergements.index', icon: BedDouble, color: 'text-teal-500' });
    }

    if (isSuperAdmin.value || isAdmin.value || isComptable.value || isReceptionniste.value) {
        items.push({ name: 'Caisse / Factures', route: 'factures.index', icon: CreditCard, color: 'text-amber-500' });
    }

    if (isSuperAdmin.value || isAdmin.value) {
        items.push({ name: 'Agents', route: 'agents.index', icon: UserCog, color: 'text-orange-500' });
        items.push({ name: 'Produits / Pharmacie', route: 'produits.index', icon: Pill, color: 'text-rose-500' });
        items.push({ name: 'Fournisseurs', route: 'fournisseurs.index', icon: Truck, color: 'text-secondary-500' });
        items.push({ name: 'Commandes (Achats)', route: 'commandes.index', icon: ShoppingCart, color: 'text-secondary-500' });
        items.push({ name: 'Réceptions (Entrées)', route: 'receptions.index', icon: ClipboardList, color: 'text-secondary-500' });
    }

    return items;
});

const showAgenda = computed(() =>
    userRoles.value.some(r => ['SuperAdmin', 'Admin', 'Médecin', 'Réceptionniste'].includes(r))
);
const showSystem = computed(() =>
    userRoles.value.some(r => ['SuperAdmin', 'Admin'].includes(r))
);
const showUsers = computed(() =>
    userRoles.value.some(r => ['SuperAdmin', 'Admin'].includes(r))
);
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
      
      <!-- Section: Menu Principal -->
      <div>
        <p v-if="isVisible" class="px-2 mb-2 text-[10px] uppercase font-bold tracking-widest text-secondary-400">
          Menu Principal
        </p>
        <div v-else class="flex justify-center mb-2">
          <div class="w-6 h-px bg-secondary-200"></div>
        </div>

        <ul class="flex flex-col gap-0.5">
          <!-- Dynamic nav items -->
          <li v-for="item in navItems" :key="item.name" class="relative group/item">
            <Link
              :href="route(item.route)"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current(item.route)
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <!-- Active indicator bar -->
              <span
                v-if="route().current(item.route)"
                class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"
              ></span>
              
              <component 
                :is="item.icon" 
                :class="[
                    'w-[18px] h-[18px] flex-shrink-0 transition-colors duration-200',
                    route().current(item.route) ? item.color : 'text-secondary-400 group-hover/item:text-secondary-600'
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

          <!-- Agenda -->
          <li v-if="showAgenda" class="relative group/item">
            <Link
              :href="route('rendezvous.index')"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current('rendezvous.*')
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <span
                v-if="route().current('rendezvous.*')"
                class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"
              ></span>
              <Calendar :class="['w-[18px] h-[18px] flex-shrink-0', route().current('rendezvous.*') ? 'text-blue-500' : 'text-secondary-400 group-hover/item:text-secondary-600']" />
              <Transition
                enter-active-class="transition-all duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
              >
                <span v-if="isVisible" class="truncate">Agenda</span>
              </Transition>
            </Link>
            <div v-if="!isExpanded && !isHovered" class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50">
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">Agenda</div>
            </div>
          </li>
        </ul>
      </div>

      <!-- Section: Système -->
      <div v-if="showSystem" class="mt-4">
        <p v-if="isVisible" class="px-2 mb-2 text-[10px] uppercase font-bold tracking-widest text-secondary-400">
          Système
        </p>
        <div v-else class="flex justify-center mb-2">
          <div class="w-6 h-px bg-secondary-200"></div>
        </div>

        <ul class="flex flex-col gap-0.5">
          <!-- Paramètres de l'hôpital -->
          <li class="relative group/item">
            <Link
              :href="route('settings.index')"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current('settings.*')
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <span v-if="route().current('settings.*')" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"></span>
              <Settings :class="['w-[18px] h-[18px] flex-shrink-0', route().current('settings.*') ? 'text-primary-500' : 'text-secondary-400 group-hover/item:text-secondary-600']" />
              <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100">
                <span v-if="isVisible" class="truncate">Paramètres</span>
              </Transition>
            </Link>
            <div v-if="!isExpanded && !isHovered" class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50">
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">Paramètres</div>
            </div>
          </li>

          <!-- Hôpitaux (Tenants) -->
          <li v-if="userRoles.includes('SuperAdmin')" class="relative group/item">
            <Link
              :href="route('platform.hospitals.index')"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current('platform.hospitals.*')
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <span v-if="route().current('platform.hospitals.*')" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"></span>
              <Building2 :class="['w-[18px] h-[18px] flex-shrink-0', route().current('platform.hospitals.*') ? 'text-primary-500' : 'text-secondary-400 group-hover/item:text-secondary-600']" />
              <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100">
                <span v-if="isVisible" class="truncate">Hôpitaux (Tenants)</span>
              </Transition>
            </Link>
            <div v-if="!isExpanded && !isHovered" class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50">
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">Hôpitaux (Tenants)</div>
            </div>
          </li>

          <!-- Licence -->
          <li class="relative group/item">
            <Link
              :href="route('license.index')"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current('license.*')
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <span v-if="route().current('license.*')" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"></span>
              <KeyRound :class="['w-[18px] h-[18px] flex-shrink-0', route().current('license.*') ? 'text-primary-500' : 'text-secondary-400 group-hover/item:text-secondary-600']" />
              <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100">
                <span v-if="isVisible" class="truncate">Abonnement & Licence</span>
              </Transition>
            </Link>
            <div v-if="!isExpanded && !isHovered" class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50">
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">Abonnement & Licence</div>
            </div>
          </li>

          <!-- Gestion Utilisateurs -->
          <li v-if="showUsers" class="relative group/item">
            <Link
              :href="route('platform.users.index')"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current('platform.users.*')
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <span v-if="route().current('platform.users.*')" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"></span>
              <UserCheck :class="['w-[18px] h-[18px] flex-shrink-0', route().current('platform.users.*') ? 'text-primary-500' : 'text-secondary-400 group-hover/item:text-secondary-600']" />
              <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100">
                <span v-if="isVisible" class="truncate">Utilisateurs</span>
              </Transition>
            </Link>
            <div v-if="!isExpanded && !isHovered" class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50">
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">Utilisateurs</div>
            </div>
          </li>

          <!-- Audit -->
          <li v-if="userRoles.includes('SuperAdmin') || userRoles.includes('Admin')" class="relative group/item">
            <Link
              :href="route('audit-logs.index')"
              :class="[
                'relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-medium transition-all duration-200',
                route().current('audit-logs.*')
                  ? 'bg-primary-50 text-primary-700 shadow-sm'
                  : 'text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start'
              ]"
            >
              <span v-if="route().current('audit-logs.*')" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 rounded-r-full bg-primary-500"></span>
              <ShieldCheck :class="['w-[18px] h-[18px] flex-shrink-0', route().current('audit-logs.*') ? 'text-primary-500' : 'text-secondary-400 group-hover/item:text-secondary-600']" />
              <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100">
                <span v-if="isVisible" class="truncate">Audit</span>
              </Transition>
            </Link>
            <div v-if="!isExpanded && !isHovered" class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 hidden lg:flex items-center z-50">
              <div class="bg-secondary-900 text-white text-xs font-medium rounded-lg px-2.5 py-1.5 whitespace-nowrap shadow-lg opacity-0 group-hover/item:opacity-100 transition-opacity duration-200">Audit</div>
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
            v-if="user?.avatar_url && !user?.avatar_url?.includes('ui-avatars')"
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
