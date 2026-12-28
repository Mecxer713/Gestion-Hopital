<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import axios from 'axios';
import { ref } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';

/** Recherche d'un diagnostic par code ou par mot. */
defineProps({ error: String });
const model = defineModel({ type: [Number, null] });
const choisi = ref(null);
const terme = ref('');
const resultats = ref([]);
const cherche = ref(false);
let minuterie;
let demande = 0;

const chercher = () => {
    clearTimeout(minuterie);
    minuterie = setTimeout(async () => {
        const numero = ++demande;
        const q = terme.value.trim();
        const { data } = q ? await axios.get(route('diagnostics.codes'), { params: { q } }) : { data: [] };
        if (numero !== demande) return; // réponse plus ancienne
        resultats.value = data;
        cherche.value = q !== '';
    }, 250);
};
const choisir = (code) => {
    choisi.value = code;
    model.value = code.id;
    resultats.value = [];
};
const changer = () => {
    choisi.value = null;
    model.value = null;
    terme.value = '';
    cherche.value = false;
};
</script>

<template>
    <div class="relative">
        <InputLabel for="code" value="Diagnostic" />
        <div v-if="choisi" class="mt-2 flex items-center justify-between rounded-xl bg-primary-50 px-4 py-2.5 text-sm ring-1 ring-inset ring-primary-200">
            <span><strong>{{ choisi.code }}</strong> {{ choisi.libelle }}<span v-if="choisi.a_declarer" class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">À déclarer</span></span>
            <button type="button" class="font-medium text-primary-700 hover:underline" @click="changer">Changer</button>
        </div>
        <input v-else id="code" v-model="terme" type="search" autocomplete="off" placeholder="Code CIM-10 ou mot : B54, paludisme" class="mt-2 block w-full rounded-xl border-0 bg-white px-4 py-2.5 text-sm shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600" @input="chercher">
        <ul v-if="resultats.length" class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl bg-white py-1 shadow-lg ring-1 ring-secondary-200">
            <li v-for="c in resultats" :key="c.id"><button type="button" class="block w-full px-4 py-2 text-left text-sm hover:bg-primary-50 focus:bg-primary-50" @click="choisir(c)"><strong>{{ c.code }}</strong> {{ c.libelle }}</button></li>
        </ul>
        <p v-else-if="cherche && !choisi" class="mt-1 text-xs text-secondary-500">Aucun code trouvé dans le catalogue.</p>
        <InputError class="mt-1" :message="error" />
    </div>
</template>
