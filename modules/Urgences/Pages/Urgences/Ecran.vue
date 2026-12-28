<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Head, router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';

defineProps({ appels: Array, attente: Object, hopital: String });
let minuterie;
onMounted(() => { minuterie = setInterval(() => router.reload({ only: ['appels', 'attente'] }), 5000); });
onBeforeUnmount(() => clearInterval(minuterie));
</script>

<template>
    <Head title="Salle d'attente" />
    <main class="flex min-h-screen flex-col bg-secondary-900 p-10 text-white">
        <h1 class="text-3xl font-semibold text-secondary-300">{{ hopital }}</h1>
        <div v-if="appels.length" class="my-auto" aria-live="polite">
            <p class="text-3xl text-secondary-300">Numéro appelé</p>
            <p class="text-[12rem] font-bold leading-none tabular-nums">{{ appels[0].numero }}</p>
            <p v-if="appels[0].salle" class="mt-4 text-6xl font-semibold text-amber-300">{{ appels[0].salle }}</p>
            <ul class="mt-12 flex flex-wrap gap-6 text-4xl text-secondary-300"><li v-for="a in appels.slice(1)" :key="a.id" class="rounded-2xl bg-secondary-800 px-6 py-4"><strong class="text-white">{{ a.numero }}</strong> {{ a.salle }}</li></ul>
        </div>
        <p v-else class="my-auto text-5xl text-secondary-300">Merci de patienter, votre numéro va s'afficher ici.</p>
        <p class="text-2xl text-secondary-300"><span v-for="(n, f) in attente" :key="f" class="mr-8">{{ f }} : {{ n }} en attente</span></p>
    </main>
</template>
