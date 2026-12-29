<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ArrowDown, ArrowUp, Ban, Check, CreditCard, Download, Eye, EyeOff, KeyRound, LogOut, Package, Pencil, RotateCcw, Trash2, X } from 'lucide-vue-next';
import { peutUrl } from '@/droits';

/** Bouton d'action dans une ligne de tableau : une icône, avec son nom au survol et pour les lecteurs d'écran. */
const props = defineProps({
    action: { type: String, required: true }, // voir, modifier, supprimer...
    titre: String,
    href: String,
    externe: Boolean, // téléchargement ou PDF : lien ordinaire
});
const bleu = 'text-primary-600 bg-primary-50 hover:bg-primary-100';
const vert = 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100';
const rouge = 'text-danger-600 bg-danger-50 hover:bg-danger-100';
const gris = 'text-secondary-600 bg-secondary-100 hover:bg-secondary-200';
const actions = {
    voir: [Eye, 'Voir', bleu], modifier: [Pencil, 'Modifier', bleu], supprimer: [Trash2, 'Supprimer', rouge],
    valider: [Check, 'Valider', vert], refuser: [X, 'Refuser', rouge], annuler: [Ban, 'Annuler', rouge], pdf: [Download, 'Télécharger le PDF', vert],
    sortie: [LogOut, 'Enregistrer la sortie', vert], facturer: [CreditCard, 'Facturer', vert], stock: [Package, 'Lots et inventaire', vert], delivrer: [Package, 'Délivrer', vert],
    droits: [KeyRound, 'Droits', bleu], monter: [ArrowUp, 'Monter', gris], descendre: [ArrowDown, 'Descendre', gris],
    masquer: [EyeOff, 'Masquer', gris], montrer: [Eye, 'Proposer à nouveau', vert], retablir: [RotateCcw, 'Rétablir', gris],
};
const [icone, nom, couleur] = actions[props.action];
const balise = computed(() => (props.href ? (props.externe ? 'a' : Link) : 'button'));
</script>

<template>
    <component
        :is="balise"
        v-if="peutUrl(href)"
        :href="href"
        :type="href ? undefined : 'button'"
        :title="titre || nom"
        :aria-label="titre || nom"
        class="inline-flex items-center justify-center rounded-lg p-2 transition-colors disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
        :class="couleur"
    ><component :is="icone" class="h-4 w-4" /></component>
</template>
