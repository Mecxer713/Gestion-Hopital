<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ArrowDown, ArrowUp, Trash2 } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Champ from '@/Components/Champ.vue';

/** Composition d'une fiche : ajouter, ordonner et régler des champs. */
defineProps({ types: Object, erreurs: { type: Object, default: () => ({}) }, racine: { type: String, default: 'champs' } });
const champs = defineModel({ type: Array, required: true });
const deplacer = (i, pas) => champs.value.splice(i + pas, 0, champs.value.splice(i, 1)[0]);
const ajouter = (type) => champs.value.push({ cle: null, libelle: '', type, options: [], requis: false, aide: '' });
const aDesChoix = (c) => ['choix', 'multiple'].includes(c.type);
const lireChoix = (c, e) => { c.options = [...new Set(e.target.value.split('\n').map((o) => o.trim()).filter(Boolean))]; };
</script>

<template>
    <div class="space-y-3">
        <div v-for="(c, i) in champs" :key="i" class="rounded-xl border border-secondary-200 p-4" :class="c.type === 'section' ? 'bg-primary-50/50' : ''">
            <div class="grid items-start gap-3 sm:grid-cols-6">
                <Champ :id="`champ_${i}`" v-model="c.libelle" class="sm:col-span-3" :label="c.type === 'section' ? 'Titre de la partie' : 'Question'" required :error="erreurs[`${racine}.${i}.libelle`]" />
                <Champ :id="`type_${i}`" v-model="c.type" class="sm:col-span-2" type="select" label="Réponse" :options="Object.entries(types).map(([value, label]) => ({ value, label }))" />
                <div class="flex justify-end gap-1 pt-8">
                    <button type="button" class="rounded p-2 text-secondary-500 hover:bg-secondary-100 disabled:opacity-30" :disabled="i === 0" aria-label="Monter" @click="deplacer(i, -1)"><ArrowUp class="h-4 w-4" /></button>
                    <button type="button" class="rounded p-2 text-secondary-500 hover:bg-secondary-100 disabled:opacity-30" :disabled="i === champs.length - 1" aria-label="Descendre" @click="deplacer(i, 1)"><ArrowDown class="h-4 w-4" /></button>
                    <button type="button" class="rounded p-2 text-danger-600 hover:bg-danger-50" aria-label="Retirer" @click="champs.splice(i, 1)"><Trash2 class="h-4 w-4" /></button>
                </div>
                <label v-if="aDesChoix(c)" class="text-sm font-medium text-secondary-900 sm:col-span-3">Choix proposés, un par ligne
                    <textarea rows="3" class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-sm shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600" :value="c.options.join('\n')" @change="lireChoix(c, $event)"></textarea>
                    <span v-if="erreurs[`${racine}.${i}.options`]" class="text-xs text-danger-600">{{ erreurs[`${racine}.${i}.options`] }}</span>
                </label>
                <template v-if="c.type !== 'section'">
                    <Champ :id="`aide_${i}`" v-model="c.aide" class="sm:col-span-2" label="Aide (facultatif)" />
                    <label class="flex items-center gap-2 pt-9 text-sm text-secondary-700"><input v-model="c.requis" type="checkbox" class="rounded border-secondary-300 text-primary-600">Obligatoire</label>
                </template>
            </div>
        </div>
        <p v-if="!champs.length" class="text-sm text-secondary-500">Aucun champ pour l'instant.</p>
        <div class="flex flex-wrap gap-3"><Bouton variante="neutre" @click="ajouter('texte')">Ajouter une question</Bouton><Bouton variante="neutre" @click="ajouter('section')">Ajouter une partie</Bouton></div>
    </div>
</template>
