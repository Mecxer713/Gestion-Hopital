<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
defineProps({
    value: {
        type: String,
    },
});
</script>

<template>
    <label class="block text-sm font-medium leading-6 text-secondary-900">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
