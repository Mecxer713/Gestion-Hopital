<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { peutUrl } from '@/droits';

const props = defineProps({
    href: String,
    externe: Boolean, // téléchargement ou PDF : lien ordinaire
    variante: { type: String, default: 'primaire' }, // primaire, neutre, danger
    type: { type: String, default: 'button' },
});
const balise = computed(() => (props.href ? (props.externe ? 'a' : Link) : 'button'));
const couleurs = {
    primaire: 'bg-primary-600 text-white hover:bg-primary-700',
    neutre: 'bg-white text-secondary-700 ring-1 ring-inset ring-secondary-300 hover:bg-secondary-50',
    danger: 'bg-danger-600 text-white hover:bg-danger-700',
};
</script>

<template>
    <!-- Un lien vers une page interdite à cette personne n'est pas affiché. -->
    <component
        v-if="peutUrl(href)"
        :is="balise"
        :href="href"
        :type="href ? undefined : type"
        class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
        :class="couleurs[variante]"
    ><slot /></component>
</template>
