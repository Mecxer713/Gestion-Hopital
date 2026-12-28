<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 hover:bg-secondary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-600 transition-all transform active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed"
    >
        <slot />
    </button>
</template>
