<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    columns: {
        type: Array,
        required: true,
        // Example: [{ key: 'id', label: 'ID' }, { key: 'name', label: 'Name' }]
    },
    data: {
        type: Object,
        required: true,
        // Laravel paginated resource
    },
    actions: {
        type: Boolean,
        default: true
    },
    editRoute: {
        type: String,
        default: ''
    },
    deleteRoute: {
        type: String,
        default: ''
    }
});
</script>

<template>
    <div class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
        <!-- Table Toolbar -->
        <div class="p-4 border-b border-secondary-200 flex justify-between items-center bg-secondary-50/50">
            <slot name="toolbar" />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-secondary-200">
                <thead class="bg-secondary-50">
                    <tr>
                        <th 
                            v-for="col in columns" 
                            :key="col.key"
                            scope="col" 
                            class="px-6 py-3 text-left text-xs font-semibold text-secondary-500 uppercase tracking-wider"
                        >
                            {{ col.label }}
                        </th>
                        <th v-if="actions" scope="col" class="relative px-6 py-3">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-secondary-200">
                    <tr v-if="!data.data || data.data.length === 0">
                        <td :colspan="columns.length + (actions ? 1 : 0)" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center justify-center text-secondary-400">
                                <svg class="h-12 w-12 mb-3 text-secondary-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                                <span class="text-sm font-medium">Aucune donnée trouvée.</span>
                                <span class="text-xs text-secondary-400 mt-1">Commencez par ajouter une nouvelle entrée.</span>
                            </div>
                        </td>
                    </tr>
                    <tr v-for="item in data.data" :key="item.id" class="hover:bg-secondary-50 transition-colors">
                        <td 
                            v-for="col in columns" 
                            :key="col.key"
                            class="px-6 py-4 whitespace-nowrap text-sm text-secondary-900"
                        >
                            <!-- Allow custom rendering via slots using the column key -->
                            <slot :name="`col-${col.key}`" :item="item">
                                {{ item[col.key] }}
                            </slot>
                        </td>
                        <td v-if="actions" class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-3">
                                <slot name="actions" :item="item"></slot>
                                <Link v-if="editRoute" :href="route(editRoute, item.id)" class="text-primary-600 hover:text-primary-900">
                                    Modifier
                                </Link>
                                <button v-if="deleteRoute" @click="$emit('delete', item.id)" class="text-rose-600 hover:text-rose-900">
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="data.links && data.links.length > 3" class="px-6 py-4 border-t border-secondary-200 flex items-center justify-between">
            <div class="flex-1 flex justify-between sm:hidden">
                <Link :href="data.prev_page_url" class="relative inline-flex items-center px-4 py-2 border border-secondary-300 text-sm font-medium rounded-md text-secondary-700 bg-white hover:bg-secondary-50" :class="{ 'opacity-50 cursor-not-allowed': !data.prev_page_url }">Précédent</Link>
                <Link :href="data.next_page_url" class="ml-3 relative inline-flex items-center px-4 py-2 border border-secondary-300 text-sm font-medium rounded-md text-secondary-700 bg-white hover:bg-secondary-50" :class="{ 'opacity-50 cursor-not-allowed': !data.next_page_url }">Suivant</Link>
            </div>
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-secondary-700">
                        Affichage de <span class="font-medium">{{ data.from || 0 }}</span> à <span class="font-medium">{{ data.to || 0 }}</span> sur <span class="font-medium">{{ data.total }}</span> résultats
                    </p>
                </div>
                <div>
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                        <Link 
                            v-for="(link, index) in data.links" 
                            :key="index"
                            :href="link.url || '#'"
                            v-html="link.label"
                            :class="[
                                link.active ? 'z-10 bg-primary-50 border-primary-500 text-primary-600' : 'bg-white border-secondary-300 text-secondary-500 hover:bg-secondary-50',
                                'relative inline-flex items-center px-4 py-2 border text-sm font-medium',
                                index === 0 ? 'rounded-l-md' : '',
                                index === data.links.length - 1 ? 'rounded-r-md' : '',
                                !link.url ? 'opacity-50 cursor-not-allowed' : ''
                            ]"
                        />
                    </nav>
                </div>
            </div>
        </div>
    </div>
</template>
