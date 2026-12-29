<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';

/** Champ de formulaire complet : libellé, saisie, aide et message d'erreur. La classe s'applique au bloc entier. */
defineOptions({ inheritAttrs: false });
const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: 'text' }, // text, number, date, select, textarea...
    options: { type: Array, default: () => [] }, // valeurs simples ou { value, label }
    error: String,
    aide: String,
});
const model = defineModel({ type: [String, Number, Boolean, null] });

const classe = 'mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 bg-white shadow-sm ring-1 ring-inset ring-secondary-300 placeholder:text-secondary-400 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6 disabled:bg-secondary-50 disabled:text-secondary-500';
const valeur = (o) => (o !== null && typeof o === 'object' ? o.value : o);
// Une option masquée depuis reste visible sur la fiche qui la porte déjà.
const visibles = computed(() => (typeof model.value !== 'string' || !model.value || props.options.some((o) => valeur(o) === model.value) ? props.options : [...props.options, model.value]));
const libelle = (o) => (o !== null && typeof o === 'object' ? o.label : o);
</script>

<template>
    <div :class="$attrs.class">
        <InputLabel :for="id" :value="label" />
        <select v-if="type === 'select'" :id="id" v-model="model" v-bind="{ ...$attrs, class: classe }">
            <option v-for="o in visibles" :key="String(valeur(o))" :value="valeur(o)">{{ libelle(o) }}</option>
        </select>
        <textarea v-else-if="type === 'textarea'" :id="id" v-model="model" rows="3" v-bind="{ ...$attrs, class: classe }"></textarea>
        <input v-else :id="id" v-model="model" :type="type" v-bind="{ ...$attrs, class: classe }">
        <p v-if="aide" class="mt-1 text-xs text-secondary-500">{{ aide }}</p>
        <InputError class="mt-1" :message="error" />
    </div>
</template>
