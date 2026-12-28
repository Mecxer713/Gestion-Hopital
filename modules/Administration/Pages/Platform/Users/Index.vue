<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Bouton from '@/Components/Bouton.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { peutRoute } from '@/droits';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Users, Building2, Shield } from 'lucide-vue-next';

const props = defineProps({
    users:              { type: Object, required: true },
    hospitals:          { type: Array,  default: () => [] },
    selectedHospitalId: { type: Number, default: null },
    roles:              { type: Array,  default: () => [] },
    services:           { type: Array,  default: () => [] },
    isSuperAdmin:       { type: Boolean, default: false },
});

const selectedHospital = ref(props.selectedHospitalId);

const columns = [
    { key: 'name',  label: 'Utilisateur' },
    { key: 'email', label: 'Email' },
    { key: 'role',  label: 'Rôle' },
];

// Filtrer par hôpital (SuperAdmin)
const filterByHospital = (hospitalId) => {
    selectedHospital.value = hospitalId;
    router.get(route('platform.users.index'), { hospital_id: hospitalId }, { preserveState: true });
};

const selectedHospitalName = computed(() =>
    props.hospitals.find(h => h.id === selectedHospital.value)?.nom_firme || 'Tous les hôpitaux'
);

// Rôles et services d'une personne
const choisi = ref(null);
const form = useForm({ roles: [], services: [] });
const ouvrir = (u) => {
    choisi.value = u;
    form.clearErrors();
    form.roles = u.roles.map((r) => r.name);
    form.services = u.services.map((s) => s.id);
};
const enregistrer = () => form.put(route('platform.users.role', choisi.value.id), { preserveScroll: true, onSuccess: () => { choisi.value = null; } });

const roleColors = {
    'SuperAdmin':     'bg-accent-50 text-accent-700 border border-accent-200',
    'Admin':          'bg-primary-50 text-primary-700 border border-primary-200',
    'Médecin':        'bg-primary-50 text-primary-700 border border-primary-200',
    'Infirmier':      'bg-accent-50 text-accent-700 border border-accent-200',
    'Réceptionniste': 'bg-amber-50 text-amber-700 border border-amber-200',
    'Pharmacien':     'bg-rose-50 text-rose-700 border border-rose-200',
    'Comptable':      'bg-emerald-50 text-emerald-700 border border-emerald-200',
};
</script>

<template>
    <Head title="Gestion des Utilisateurs" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary-100">
                        <Users class="w-5 h-5 text-primary-600" />
                    </div>
                    <div>
                        <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Gestion des Utilisateurs</h2>
                        <p class="text-sm text-secondary-400 mt-0.5">
                            {{ isSuperAdmin ? 'Tous les hôpitaux' : selectedHospitalName }}
                        </p>
                    </div>
                </div>

                <!-- Hospital filter (SuperAdmin only) -->
                <div v-if="isSuperAdmin && hospitals.length" class="flex items-center gap-2">
                    <Building2 class="w-4 h-4 text-secondary-400" />
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="hospital in hospitals"
                            :key="hospital.id"
                            @click="filterByHospital(hospital.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-all"
                            :class="selectedHospital === hospital.id
                                ? 'bg-primary-600 text-white border-primary-600 shadow-sm'
                                : 'bg-white text-secondary-600 border-secondary-200 hover:border-primary-300 hover:text-primary-600'"
                        >
                            <!-- Logo hôpital miniature -->
                            <img
                                v-if="hospital.logo && hospital.logo !== 'default.png'"
                                :src="'/storage/' + hospital.logo"
                                class="w-4 h-4 rounded-sm object-contain"
                                :alt="hospital.nom_firme"
                            />
                            <Building2 v-else class="w-3.5 h-3.5" />
                            {{ hospital.nom_firme }}
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto">
            <DataTable
                :columns="columns"
                :data="users"
                :actions="true"
                :sortable="true"
            >
                <!-- Custom: Utilisateur -->
                <template #col-name="{ item }">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 h-9 w-9 rounded-xl bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center text-primary-700 font-bold text-sm">
                            {{ item.name?.charAt(0)?.toUpperCase() }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-secondary-900">{{ item.name }}</p>
                            <p class="text-xs text-secondary-400">ID #{{ item.id }}</p>
                        </div>
                    </div>
                </template>

                <!-- Custom: Rôle avec changement inline -->
                <template #col-role="{ item }">
                    <div class="relative">
                        <div class="flex items-center gap-2">
                            <span
                                v-for="role in (item.roles || [])"
                                :key="role.name"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold"
                                :class="roleColors[role.name] || 'bg-secondary-50 text-secondary-700 border border-secondary-200'"
                            >
                                <Shield class="w-3 h-3" />
                                {{ role.libelle || role.name }}
                            </span>
                            <span v-if="item.services?.length" class="text-xs text-secondary-500">{{ item.services.map((s) => s.nom).join(', ') }}</span>
                            <span v-if="!item.roles?.length" class="text-xs text-secondary-400 italic">Sans rôle</span>
                        </div>
                    </div>
                </template>

                <template #actions="{ item }">
                    <template v-if="item.id !== $page.props.auth.user.id && peutRoute('platform.users.role')">
                        <button type="button" class="rounded-lg border border-secondary-200 bg-white px-3 py-1.5 text-xs font-semibold text-secondary-700 hover:border-primary-300" @click="ouvrir(item)">Rôles et services</button>
                        <Link v-if="item.proprietaite_id" :href="route('droits.personne', item.id)" class="rounded-lg border border-secondary-200 bg-white px-3 py-1.5 text-xs font-semibold text-secondary-700 hover:border-primary-300">Droits personnels</Link>
                    </template>
                </template>
            </DataTable>
        </div>

        <Modal :show="!!choisi" @close="choisi = null">
            <form v-if="choisi" class="space-y-6 p-6" @submit.prevent="enregistrer">
                <h3 class="text-lg font-semibold text-secondary-900">{{ choisi.name }}</h3>
                <fieldset>
                    <legend class="text-sm font-medium text-secondary-900">Rôles</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <label v-for="r in roles" :key="r.nom" class="flex items-center gap-2 text-sm" :class="r.permis ? 'text-secondary-800' : 'text-secondary-400'"><input v-model="form.roles" type="checkbox" :value="r.nom" :disabled="!r.permis" class="rounded border-secondary-300">{{ r.libelle }}</label>
                    </div>
                    <InputError :message="form.errors.roles" />
                </fieldset>
                <fieldset v-if="services.length">
                    <legend class="text-sm font-medium text-secondary-900">Services</legend>
                    <p class="text-xs text-secondary-500">Affectée à un service, la personne ne modifie que les dossiers des patients de ce service.</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <label v-for="s in services" :key="s.id" class="flex items-center gap-2 text-sm text-secondary-800"><input v-model="form.services" type="checkbox" :value="s.id" class="rounded border-secondary-300">{{ s.nom }}</label>
                    </div>
                </fieldset>
                <div class="flex justify-end gap-3"><Bouton variante="neutre" @click="choisi = null">Annuler</Bouton><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
