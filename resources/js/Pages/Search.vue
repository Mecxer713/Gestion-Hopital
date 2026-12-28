<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    query: String,
    results: Array
});
</script>

<template>
    <Head title="Recherche Globale" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Résultats de recherche pour "{{ query }}"
                </h2>
            </div>
        </template>

        <div class="max-w-7xl mx-auto space-y-6">
            <div v-if="results.length > 0" class="bg-white shadow-sm border border-secondary-100 rounded-2xl overflow-hidden">
                <ul role="list" class="divide-y divide-secondary-100">
                    <li v-for="result in results" :key="result.type + result.id">
                        <Link :href="result.url" class="block hover:bg-secondary-50 transition-colors duration-150">
                            <div class="px-6 py-4 flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-12 w-12 rounded-xl bg-primary-100 flex items-center justify-center text-primary-600 font-bold">
                                        {{ result.type.charAt(0) }}
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-semibold text-secondary-900">{{ result.title }}</div>
                                        <div class="text-sm text-secondary-500">{{ result.subtitle }}</div>
                                    </div>
                                </div>
                                <div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-secondary-100 text-secondary-800">
                                        {{ result.type }}
                                    </span>
                                </div>
                            </div>
                        </Link>
                    </li>
                </ul>
            </div>
            <div v-else class="text-center py-12 bg-white shadow-sm border border-secondary-100 rounded-2xl">
                <svg class="mx-auto h-12 w-12 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-secondary-900">Aucun résultat trouvé</h3>
                <p class="mt-1 text-sm text-secondary-500">Essayez de chercher avec un autre mot-clé.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
