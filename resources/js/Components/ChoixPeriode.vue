<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Champ from '@/Components/Champ.vue';

/** Période d'un rapport (App\Support\Periode). Recharge l'adresse donnée avec « periode », « du » et « au ». */
const props = defineProps({
    periode: { type: Object, required: true },
    choix: { type: Object, required: true },
    adresse: { type: String, required: true },
    seulement: { type: Array, default: () => [] }, // props à recharger, toutes par défaut
});
const emit = defineEmits(['charge']);
const choisi = ref(props.periode.choix);
const du = ref(props.periode.du);
const au = ref(props.periode.au);
const erreur = ref('');
const options = Object.entries(props.choix).map(([value, label]) => ({ value, label }));
watch(() => props.periode, (p) => { choisi.value = p.choix; du.value = p.du; au.value = p.au; });

const recharger = () => {
    const libre = choisi.value === 'libre';
    erreur.value = '';
    if (libre && (!du.value || !au.value)) return;
    if (libre && du.value > au.value) {
        erreur.value = 'La date de fin vient avant la date de début.';
        return;
    }
    router.get(props.adresse, { periode: choisi.value, ...(libre ? { du: du.value, au: au.value } : {}) }, {
        only: props.seulement, preserveState: true, preserveScroll: true, replace: true,
        onStart: () => emit('charge', true), onFinish: () => emit('charge', false),
        onError: (e) => { erreur.value = Object.values(e)[0]; },
    });
};
</script>

<template>
    <div class="flex flex-wrap items-start gap-2">
        <Champ id="periode" v-model="choisi" type="select" label="Période" :options="options" @change="recharger" />
        <template v-if="choisi === 'libre'">
            <Champ id="du" v-model="du" type="date" label="Du" :max="au" :error="erreur" @change="recharger" />
            <Champ id="au" v-model="au" type="date" label="Au" :min="du" @change="recharger" />
        </template>
    </div>
</template>
