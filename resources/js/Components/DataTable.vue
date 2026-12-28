<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { peutRoute } from '@/droits';
import { Pencil, Trash2, ArrowUpDown, ArrowUp, ArrowDown, Inbox } from 'lucide-vue-next';

const props = defineProps({
    columns: {
        type: Array,
        required: true,
    },
    data: {
        type: Object,
        required: true,
    },
    actions: {
        type: Boolean,
        default: true,
    },
    editRoute: {
        type: String,
        default: '',
    },
    deleteRoute: {
        type: String,
        default: '',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    sortable: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['delete', 'sort']);

// Client-side sort
const sortKey = ref('');
const sortDir = ref('asc');

const sortedData = computed(() => {
    if (!props.sortable || !sortKey.value || !props.data?.data) return props.data?.data || [];
    return [...props.data.data].sort((a, b) => {
        const valA = a[sortKey.value] ?? '';
        const valB = b[sortKey.value] ?? '';
        const cmp = String(valA).localeCompare(String(valB), 'fr', { sensitivity: 'base' });
        return sortDir.value === 'asc' ? cmp : -cmp;
    });
});

const toggleSort = (key) => {
    if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortDir.value = 'asc';
    }
    emit('sort', { key, dir: sortDir.value });
};
</script>

<template>
    <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
        <!-- Table Toolbar -->
        <div class="p-4 border-b border-secondary-200 flex items-center justify-between gap-4 bg-secondary-50/30">
            <slot name="toolbar" />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-secondary-50 border-b border-secondary-200">
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            scope="col"
                            class="px-5 py-3 text-left text-xs font-bold text-secondary-500 uppercase tracking-wider"
                            :class="sortable ? 'cursor-pointer select-none hover:bg-secondary-100 transition-colors' : ''"
                            @click="sortable && toggleSort(col.key)"
                        >
                            <div class="flex items-center gap-1.5">
                                {{ col.label }}
                                <template v-if="sortable">
                                    <ArrowUp v-if="sortKey === col.key && sortDir === 'asc'" class="w-3 h-3 text-primary-500" />
                                    <ArrowDown v-else-if="sortKey === col.key && sortDir === 'desc'" class="w-3 h-3 text-primary-500" />
                                    <ArrowUpDown v-else class="w-3 h-3 text-secondary-300" />
                                </template>
                            </div>
                        </th>
                        <th v-if="actions" scope="col" class="px-5 py-3 text-right text-xs font-bold text-secondary-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-secondary-100">
                    <!-- Skeleton loading rows -->
                    <template v-if="loading">
                        <tr v-for="i in 5" :key="'skeleton-' + i" class="animate-pulse">
                            <td v-for="col in columns" :key="col.key" class="px-5 py-4">
                                <div class="h-4 bg-secondary-100 rounded-lg" :style="{ width: (Math.random() * 40 + 40) + '%' }"></div>
                            </td>
                            <td v-if="actions" class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <div class="h-7 w-16 bg-secondary-100 rounded-lg"></div>
                                    <div class="h-7 w-20 bg-secondary-100 rounded-lg"></div>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <!-- Empty state -->
                    <tr v-else-if="!data.data || data.data.length === 0">
                        <td :colspan="columns.length + (actions ? 1 : 0)" class="px-5 py-20 text-center">
                            <div class="flex flex-col items-center justify-center text-secondary-400">
                                <div class="h-16 w-16 rounded-2xl bg-secondary-50 flex items-center justify-center mb-4">
                                    <Inbox class="h-8 w-8 text-secondary-300" />
                                </div>
                                <span class="text-sm font-semibold text-secondary-600">Aucune donnée trouvée</span>
                                <span class="text-xs text-secondary-400 mt-1">Commencez par ajouter une nouvelle entrée.</span>
                            </div>
                        </td>
                    </tr>

                    <!-- Data rows -->
                    <tr
                        v-else
                        v-for="item in sortable ? sortedData : (data.data || [])"
                        :key="item.id"
                        class="hover:bg-secondary-50/60 transition-colors duration-150 group"
                    >
                        <td
                            v-for="col in columns"
                            :key="col.key"
                            class="px-5 py-3.5 text-sm text-secondary-800"
                        >
                            <slot :name="`col-${col.key}`" :item="item">
                                {{ item[col.key] }}
                            </slot>
                        </td>

                        <td v-if="actions" class="px-5 py-3.5 text-right">
                            <div class="flex items-center justify-end gap-2 opacity-70 group-hover:opacity-100 transition-opacity">
                                <!-- Custom actions slot -->
                                <slot name="actions" :item="item"></slot>

                                <!-- Default Edit button -->
                                <Link
                                    v-if="editRoute && peutRoute(editRoute)"
                                    :href="route(editRoute, item.id)"
                                    title="Modifier"
                                    class="inline-flex items-center justify-center p-2 rounded-lg text-primary-600 bg-primary-50 hover:bg-primary-100 hover:text-primary-700 transition-colors"
                                >
                                    <Pencil class="w-4 h-4" />
                                </Link>

                                <!-- Default Delete button -->
                                <button
                                    v-if="deleteRoute && !item.valide_le && peutRoute(deleteRoute)"
                                    @click="$emit('delete', item.id)"
                                    title="Supprimer"
                                    class="inline-flex items-center justify-center p-2 rounded-lg text-danger-600 bg-danger-50 hover:bg-danger-100 hover:text-danger-700 transition-colors"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="data.links && data.links.length > 3" class="px-5 py-4 border-t border-secondary-100 flex items-center justify-between bg-secondary-50/30">
            <div class="text-sm text-secondary-500">
                Affichage de <span class="font-semibold text-secondary-700">{{ data.from || 0 }}</span>
                à <span class="font-semibold text-secondary-700">{{ data.to || 0 }}</span>
                sur <span class="font-semibold text-secondary-700">{{ data.total }}</span> résultats
            </div>

            <nav class="flex items-center gap-1" aria-label="Pagination">
                <Link
                    v-for="(link, index) in data.links"
                    :key="index"
                    :href="link.url || '#'"
                    v-html="link.label"
                    :class="[
                        'inline-flex items-center justify-center min-w-[36px] h-9 px-3 text-sm font-medium rounded-lg border transition-all',
                        link.active
                            ? 'bg-primary-600 border-primary-600 text-white shadow-sm'
                            : 'bg-white border-secondary-200 text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900',
                        !link.url ? 'opacity-40 cursor-not-allowed pointer-events-none' : '',
                    ]"
                />
            </nav>
        </div>
    </div>
</template>
