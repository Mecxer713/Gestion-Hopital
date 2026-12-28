<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';

/** Page précédente et suivante d'une liste paginée par Laravel. */
defineProps({ page: { type: Object, required: true } });
const classe = 'rounded-lg px-3 py-1.5 text-sm font-medium text-primary-700 hover:bg-primary-50';
</script>

<template>
    <nav v-if="page.last_page > 1" class="mt-4 flex items-center justify-between text-sm text-secondary-500" aria-label="Pagination">
        <span>Page {{ page.current_page }} sur {{ page.last_page }}</span>
        <span>
            <Link v-if="page.prev_page_url" :href="page.prev_page_url" preserve-scroll preserve-state :class="classe">Précédente</Link>
            <Link v-if="page.next_page_url" :href="page.next_page_url" preserve-scroll preserve-state :class="classe">Suivante</Link>
        </span>
    </nav>
</template>
