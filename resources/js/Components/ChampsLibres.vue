<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';

/** Affiche les champs définis par l'hôpital. Le modèle est un objet { cle: valeur }. */
defineProps({ champs: Array, erreurs: { type: Object, default: () => ({}) }, racine: { type: String, default: 'valeurs' } });
const valeurs = defineModel({ type: Object, required: true });
const basculer = (cle, option) => {
    const choisis = valeurs.value[cle] || [];
    valeurs.value[cle] = choisis.includes(option) ? choisis.filter((o) => o !== option) : [...choisis, option];
};
const types = { nombre: 'number', date: 'date', long: 'textarea', choix: 'select', ouinon: 'select' };
const options = (c) => [{ value: null, label: 'Non précisé' }, ...(c.type === 'ouinon' ? [{ value: true, label: 'Oui' }, { value: false, label: 'Non' }] : c.options)];
</script>

<template>
    <div class="grid items-start gap-5 sm:grid-cols-2">
        <template v-for="c in champs" :key="c.cle">
            <h3 v-if="c.type === 'section'" class="border-b border-secondary-100 pb-2 pt-3 text-sm font-semibold text-primary-700 sm:col-span-2">{{ c.libelle }}</h3>
            <fieldset v-else-if="c.type === 'multiple'" class="sm:col-span-2">
                <legend class="text-sm font-medium text-secondary-900">{{ c.libelle }}<span v-if="c.requis" class="text-danger-600"> *</span></legend>
                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2"><label v-for="o in c.options" :key="o" class="flex items-center gap-2 text-sm text-secondary-700"><input type="checkbox" class="rounded border-secondary-300 text-primary-600" :checked="(valeurs[c.cle] || []).includes(o)" @change="basculer(c.cle, o)">{{ o }}</label></div>
                <p v-if="c.aide" class="mt-1 text-xs text-secondary-500">{{ c.aide }}</p>
                <InputError class="mt-1" :message="erreurs[`${racine}.${c.cle}`]" />
            </fieldset>
            <Champ v-else :id="`libre_${c.cle}`" v-model="valeurs[c.cle]" :class="c.type === 'long' ? 'sm:col-span-2' : ''" :type="types[c.type] || 'text'" :step="c.type === 'nombre' ? 'any' : undefined" :options="types[c.type] === 'select' ? options(c) : undefined" :label="c.libelle + (c.requis ? ' *' : '')" :aide="c.aide" :error="erreurs[`${racine}.${c.cle}`]" />
        </template>
    </div>
</template>
