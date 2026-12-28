<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import { Building2, Building, ChevronRight, Search, X, Check } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    show: Boolean,
    intendedUrl: {
        type: String,
        default: ''
    }
});

const { t, locale } = useI18n({ useScope: 'global' });
const emit = defineEmits(['close']);
const page = usePage();
const searchQuery = ref('');
const hospitals = computed(() => page.props.auth.tenant?.hospitals || []);
const selectedId = ref(page.props.auth.tenant?.selected_id || '');

const filteredHospitals = computed(() => {
    if (!searchQuery.value.trim()) return hospitals.value;
    const q = searchQuery.value.toLowerCase();
    return hospitals.value.filter(h => 
        h.nom_firme?.toLowerCase().includes(q)
    );
});

const submit = () => {
    
    router.post(route('platform.tenant.switch'), {
        hospital_id: selectedId.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            if (props.intendedUrl) {
                router.visit(props.intendedUrl);
            }
            emit('close');
        }
    });
};

const selectHospital = (id) => {
    if (selectedId.value === id) {
        selectedId.value = null; // Désélection
    } else {
        selectedId.value = id;
    }
    submit();
};

const getStatusConfig = (status) => {
    switch(status) {
        case 'active': return { label: t('license.status.active', 'Actif'), color: 'bg-emerald-500' };
        case 'suspended': return { label: t('license.status.suspended', 'Suspendu'), color: 'bg-amber-500' };
        case 'revoked': return { label: t('license.status.revoked', 'Révoqué'), color: 'bg-danger-500' };
        case 'expired': return { label: t('license.status.expired', 'Expiré'), color: 'bg-danger-500' };
        case 'none': 
        default: return { label: t('license.status.none', 'Non licencié'), color: 'bg-secondary-400' };
    }
};
</script>

<template>
    <Modal :show="show" maxWidth="md" :closeable="true" @close="emit('close')">
        <div class="p-6 bg-white text-secondary-900 relative">
            <!-- Close Button -->
            <button @click="emit('close')" class="absolute top-4 right-4 p-2 text-secondary-400 hover:text-secondary-600 hover:bg-secondary-50 rounded-lg transition-colors">
                <X class="w-5 h-5" />
            </button>
            
            <!-- Header -->
            <div class="flex items-center gap-3.5 mb-5 pr-8">
                <div class="w-12 h-12 rounded-2xl bg-primary-50 border border-primary-100 flex items-center justify-center flex-shrink-0">
                    <Building2 class="w-6 h-6 text-primary-600" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-secondary-900 tracking-tight">
                        {{ t('tenant.select_context') }}
                    </h2>
                    <p class="text-xs text-secondary-500 mt-0.5">
                        {{ t('tenant.select_hospital_desc') }}
                    </p>
                </div>
            </div>

            <!-- Search input (Searchable Select) -->
            <div class="relative mb-4">
                <Search class="w-4 h-4 text-secondary-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input
                    v-model="searchQuery"
                    type="text"
                    :placeholder="t('tenant.search_placeholder')"
                    class="w-full pl-10 pr-9 py-2.5 bg-secondary-50 border border-secondary-200 rounded-xl text-sm text-secondary-900 placeholder-secondary-400 focus:bg-white focus:border-primary-500 focus:ring-2 focus:ring-primary-100 transition-all outline-none"
                />
                <button
                    v-if="searchQuery"
                    @click="searchQuery = ''"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-secondary-400 hover:text-secondary-600 p-0.5 rounded-md"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>

            <!-- Selectable Hospital List -->
            <div class="space-y-2 max-h-[50vh] overflow-y-auto pr-1 scrollbar-thin scrollbar-thumb-secondary-200">
                <button
                    v-for="hospital in filteredHospitals"
                    :key="hospital.id"
                    @click="selectHospital(hospital.id)"
                    class="w-full flex items-center justify-between p-3.5 rounded-xl border transition-all duration-200 text-left group"
                    :class="[
                        selectedId === hospital.id 
                            ? 'border-primary-500 bg-primary-50/60 shadow-sm' 
                            : 'border-secondary-100 hover:border-primary-300 hover:bg-secondary-50/80'
                    ]"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-lg overflow-hidden bg-white border border-secondary-200 flex items-center justify-center flex-shrink-0 shadow-2xs">
                            <img v-if="hospital.logo_url" :src="hospital.logo_url" class="w-full h-full object-cover" />
                            <Building v-else class="w-5 h-5 text-secondary-400" />
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-secondary-900 group-hover:text-primary-700 transition-colors text-sm truncate">
                                {{ hospital.nom_firme }}
                            </div>
                            <div class="text-[11px] text-secondary-500 mt-0.5 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full inline-block" :class="getStatusConfig(hospital.status).color"></span>
                                {{ getStatusConfig(hospital.status).label }}
                            </div>
                        </div>
                    </div>
                    
                    <div 
                        class="w-7 h-7 rounded-lg flex items-center justify-center transition-all flex-shrink-0 ml-2"
                        :class="selectedId === hospital.id ? 'bg-primary-600 text-white' : 'bg-secondary-100 text-secondary-400 group-hover:bg-primary-100 group-hover:text-primary-600'"
                    >
                        <Check v-if="selectedId === hospital.id" class="w-4 h-4" />
                        <ChevronRight v-else class="w-4 h-4" />
                    </div>
                </button>

                <!-- Empty search state -->
                <div v-if="filteredHospitals.length === 0" class="text-center py-8">
                    <Building class="w-8 h-8 text-secondary-300 mx-auto mb-2" />
                    <p class="text-sm font-medium text-secondary-600">{{ t('tenant.no_result_found') }}</p>
                    <p class="text-xs text-secondary-400 mt-0.5">{{ t('tenant.try_another_search') }}</p>
                </div>
            </div>
        </div>
    </Modal>
</template>
