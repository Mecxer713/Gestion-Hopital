<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Pages from '@/Components/Pages.vue';
import { visiter } from '@/tableau';

/** Pages d'une liste paginée par le serveur (App\Support\Tableau). */
defineProps({ page: { type: Object, required: true } });
</script>

<template>
    <Pages
        :courante="page.current_page" :derniere="page.last_page" :de="page.from" :a="page.to" :total="page.total" :par="page.per_page"
        @aller="(n) => visiter({ page: n > 1 ? n : '' })" @par="(par) => visiter({ par })"
    />
</template>
