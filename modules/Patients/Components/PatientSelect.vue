<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';

/** Recherche d'un patient par nom, téléphone ou numéro de dossier. */
const props = defineProps({
    label: { type: String, default: 'Patient' },
    id: { type: String, default: 'patient' },
    initial: Object, // patient déjà choisi : { id, nom_pat, num_dossier }
    error: String,
});
const model = defineModel({ type: [Number, String, null] });
const emit = defineEmits(['choisi']);

const choisi = ref(props.initial || null);
const terme = ref('');
const resultats = ref([]);
const cherche = ref(false);
let minuterie;
let demande = 0;

const chercher = () => {
    clearTimeout(minuterie);
    minuterie = setTimeout(async () => {
        const numero = ++demande;
        if (terme.value.trim().length < 2) {
            resultats.value = [];
            cherche.value = false;
            return;
        }
        const { data } = await axios.get(route('patients.recherche'), { params: { q: terme.value } });
        if (numero === demande) { // ignore une réponse plus ancienne
            resultats.value = data;
            cherche.value = true;
        }
    }, 250);
};
const choisir = (p) => {
    choisi.value = p;
    model.value = p.id;
    resultats.value = [];
    terme.value = '';
    cherche.value = false;
    emit('choisi', p);
};
const retirer = () => {
    choisi.value = null;
    model.value = null;
    emit('choisi', null);
};
</script>

<template>
    <div class="relative">
        <InputLabel :for="id" :value="label" />
        <div v-if="choisi" class="mt-2 flex items-center justify-between rounded-xl bg-primary-50 px-4 py-2.5 ring-1 ring-inset ring-primary-200">
            <span class="text-sm text-secondary-900">
                <strong>{{ choisi.nom_pat }}</strong>
                <span class="ml-2 text-secondary-500">{{ [choisi.num_dossier, choisi.age, choisi.tel_pat].filter(Boolean).join(' · ') }}</span>
            </span>
            <button type="button" class="text-sm font-medium text-primary-700 hover:underline" @click="retirer">Changer</button>
        </div>
        <input
            v-else
            :id="id"
            v-model="terme"
            type="search"
            autocomplete="off"
            placeholder="Nom, téléphone ou numéro de dossier"
            class="mt-2 block w-full rounded-xl border-0 px-4 py-2.5 text-secondary-900 bg-white shadow-sm ring-1 ring-inset ring-secondary-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 sm:text-sm sm:leading-6"
            @input="chercher"
        >
        <ul v-if="resultats.length" class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl bg-white py-1 shadow-lg ring-1 ring-secondary-200">
            <li v-for="p in resultats" :key="p.id">
                <button type="button" class="block w-full px-4 py-2 text-left text-sm hover:bg-primary-50 focus:bg-primary-50" @click="choisir(p)">
                    <strong>{{ p.nom_pat }}</strong>
                    <span class="block text-xs text-secondary-500">{{ [p.num_dossier, p.age, p.tel_pat].filter(Boolean).join(' · ') }}</span>
                </button>
            </li>
        </ul>
        <p v-else-if="cherche && !choisi" class="mt-1 text-xs text-secondary-500">Aucun patient trouvé.</p>
        <InputError class="mt-1" :message="error" />
    </div>
</template>
