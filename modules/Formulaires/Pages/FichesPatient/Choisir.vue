<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';

defineProps({ patient: Object, formulaires: Array });
</script>

<template>
    <PageModule titre="Remplir une fiche" :sous-titre="`${patient.nom_pat}, dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-5xl">
        <p v-if="!formulaires.length" class="text-sm text-secondary-500">Aucune fiche active.</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <Link v-for="f in formulaires" :key="f.id" :href="route('fiches-patient.create', [patient.id, f.id])" class="rounded-2xl border border-secondary-200 bg-white p-5 shadow-sm hover:border-primary-400 hover:shadow">
                <p class="font-semibold text-secondary-900">{{ f.titre }}</p><p class="mt-1 text-sm text-secondary-500">{{ f.description }}</p>
            </Link>
        </div>
    </PageModule>
</template>
