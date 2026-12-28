<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Lock } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import { dateHeure } from '@/format';
import { peutRoute } from '@/droits';

/** Signature d'une pièce, puis ses avenants. Une pièce validée ne change plus. */
const props = defineProps({
    piece: { type: Object, required: true }, // valide_le, valide_par, avenants
    valider: String, // nom de route ; vide si la signature se fait ailleurs
    avenant: String,
    texte: { type: String, default: 'Valider et signer' },
    aide: { type: String, default: 'Après la validation, cette pièce ne se modifie plus. Une correction se fait par avenant.' },
});
const form = useForm({ motif: '', texte: '' });
const signable = computed(() => props.valider && !props.piece.valide_le && peutRoute(props.valider));
const signer = () => {
    if (confirm(`${props.texte} ? ${props.aide}`)) router.post(route(props.valider, props.piece.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Carte v-if="piece.valide_le || signable" titre="Validation">
        <p v-if="piece.valide_le" class="flex items-center gap-2 text-sm text-secondary-700"><Lock class="h-4 w-4" />Validé le {{ dateHeure(piece.valide_le) }}<template v-if="piece.valide_par"> par {{ piece.valide_par.name }}</template>. Cette pièce ne change plus.</p>
        <div v-else class="flex flex-wrap items-center justify-between gap-4"><p class="text-sm text-secondary-500">{{ aide }}</p><Bouton @click="signer">{{ texte }}</Bouton></div>

        <ul v-if="piece.avenants?.length" class="mt-4 space-y-3">
            <li v-for="a in piece.avenants" :key="a.id" class="rounded-xl border border-warning-200 bg-warning-50 p-4 text-sm">
                <p class="font-semibold text-secondary-900">Avenant du {{ dateHeure(a.created_at) }}, {{ a.auteur }}</p>
                <p class="text-secondary-600">Motif : {{ a.motif }}</p>
                <p class="mt-2 whitespace-pre-line text-secondary-900">{{ a.texte }}</p>
            </li>
        </ul>
        <form v-if="avenant && piece.valide_le && peutRoute(avenant)" class="mt-5 space-y-4 border-t border-secondary-100 pt-5" @submit.prevent="form.post(route(avenant, piece.id), { preserveScroll: true, onSuccess: () => form.reset() })">
            <Champ id="avenant_motif" v-model="form.motif" label="Motif de l'avenant" required :error="form.errors.motif" />
            <Champ id="avenant_texte" v-model="form.texte" type="textarea" label="Rectification" required :error="form.errors.texte" />
            <div class="flex justify-end"><Bouton type="submit" variante="neutre" :disabled="form.processing">Ajouter l'avenant</Bouton></div>
        </form>
    </Carte>
</template>
