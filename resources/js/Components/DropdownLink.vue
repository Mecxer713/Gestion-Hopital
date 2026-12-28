<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2 text-start text-sm leading-5 text-secondary-700 transition duration-150 ease-in-out hover:bg-secondary-100 focus:bg-secondary-100 focus:outline-none dark:text-secondary-300 dark:hover:bg-secondary-800 dark:focus:bg-secondary-800"
    >
        <slot />
    </Link>
</template>
