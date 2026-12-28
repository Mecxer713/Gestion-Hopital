<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import { peutRoute } from '@/droits';

const props = defineProps({ soin: Object });
const noter = (fait) => {
    const commentaire = fait ? null : prompt(`Pourquoi « ${props.soin.libelle} » n'a pas été fait ?`);
    if (fait || commentaire) router.patch(route('soins.executer', props.soin.id), { fait, commentaire }, { preserveScroll: true });
};
</script>

<template>
    <span v-if="peutRoute('soins.executer')" class="inline-flex gap-2">
        <button type="button" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700" @click="noter(true)">Fait</button>
        <button type="button" class="rounded-lg bg-white px-3 py-2 text-xs font-semibold text-secondary-700 ring-1 ring-inset ring-secondary-300 hover:bg-secondary-50" @click="noter(false)">Non fait</button>
    </span>
</template>
