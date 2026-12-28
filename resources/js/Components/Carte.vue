<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
defineProps({ titre: String, aide: String });
</script>

<template>
    <section class="bg-white rounded-2xl shadow-sm border border-secondary-200 p-6">
        <div v-if="titre || $slots.actions" class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-semibold text-secondary-900">{{ titre }}</h3>
                <p v-if="aide" class="text-sm text-secondary-500">{{ aide }}</p>
            </div>
            <div class="flex gap-2"><slot name="actions" /></div>
        </div>
        <slot />
    </section>
</template>
