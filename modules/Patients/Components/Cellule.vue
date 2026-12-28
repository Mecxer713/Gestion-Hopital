<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { date, dateHeure, montant, teinte } from '@/format';

/** Affiche une valeur du dossier selon le type de sa colonne : les modules n'ont pas de page à écrire. */
defineProps({ colonne: Object, ligne: Object });
</script>

<template>
    <span v-if="colonne.type === 'date'">{{ ligne[colonne.key] ? date(ligne[colonne.key]) : colonne.vide }}</span>
    <span v-else-if="colonne.type === 'dateHeure'">{{ dateHeure(ligne[colonne.key]) }}</span>
    <span v-else-if="colonne.type === 'montant'">{{ montant(ligne[colonne.key], ligne.devise) }}</span>
    <span v-else-if="colonne.type === 'statut'" class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne[colonne.key])">{{ ligne[colonne.key] }}</span>
    <span v-else-if="colonne.type === 'valeurs'">
        <span v-for="(v, i) in ligne[colonne.key]" :key="i" class="mr-3 inline-block" :class="{ 'font-semibold text-danger-700': v.anormal }">{{ v.texte }}{{ v.anormal ? ' (anormal)' : '' }}</span>
    </span>
    <template v-else-if="colonne.type === 'lien'">
        <a v-if="ligne[colonne.key]?.fichier" class="text-primary-600 hover:underline" :href="ligne[colonne.key].url" target="_blank" rel="noopener">{{ ligne[colonne.key].texte }}</a>
        <Link v-else-if="ligne[colonne.key]?.url" class="text-primary-600 hover:underline" :href="ligne[colonne.key].url">{{ ligne[colonne.key].texte }}</Link>
        <span v-else-if="ligne[colonne.key]">{{ ligne[colonne.key].texte }}</span>
    </template>
    <span v-else class="whitespace-pre-line">{{ ligne[colonne.key] }}</span>
</template>
