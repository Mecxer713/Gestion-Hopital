<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

/** Mise en page commune : titre, sous-titre, lien de retour et actions. */
defineProps({
    titre: { type: String, required: true },
    sousTitre: String,
    retour: String,
    largeur: { type: String, default: 'max-w-7xl' },
});
</script>

<template>
    <Head :title="titre" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link v-if="retour" :href="retour" class="text-sm font-medium text-primary-600 hover:text-primary-700">&larr; Retour</Link>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">{{ titre }}</h2>
                    <p v-if="sousTitre" class="mt-1 text-sm text-secondary-500">{{ sousTitre }}</p>
                </div>
                <div class="flex flex-wrap gap-2"><slot name="actions" /></div>
            </div>
        </template>
        <div class="mx-auto py-6 space-y-6" :class="largeur"><slot /></div>
    </AuthenticatedLayout>
</template>
