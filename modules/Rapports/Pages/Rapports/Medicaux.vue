<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import ChoixPeriode from '@/Components/ChoixPeriode.vue';
import PageModule from '@/Components/PageModule.vue';
import Chiffre from '@modules/Rapports/Components/Chiffre.vue';

const props = defineProps({ periode: Object, choix: Object, parties: Array });
const parametres = computed(() => ({ periode: props.periode.choix, ...(props.periode.choix === 'libre' ? { du: props.periode.du, au: props.periode.au } : {}) }));
</script>

<template>
    <PageModule titre="Rapports médicaux" :sous-titre="`${periode.texte}. Chiffres sans aucun nom de patient.`">
        <template #actions>
            <ChoixPeriode :periode="periode" :choix="choix" :adresse="route('rapports.medicaux.index')" />
            <template v-if="parties.length">
                <Bouton class="mt-8 self-start" variante="neutre" externe :href="route('rapports.medicaux.excel', { rapport: 'tous', ...parametres })">Tout en Excel</Bouton>
                <Bouton class="mt-8 self-start" variante="neutre" externe :href="route('rapports.medicaux.pdf', { rapport: 'tous', ...parametres })">Tout en PDF</Bouton>
            </template>
        </template>
        <p v-if="!parties.length" class="rounded-2xl bg-white p-6 text-sm text-secondary-600 ring-1 ring-secondary-200">Aucun rapport ne correspond à vos droits. Demandez à l'administrateur de l'hôpital.</p>
        <section v-for="p in parties" :key="p.titre">
            <h3 class="mb-3 text-lg font-semibold text-secondary-900">{{ p.titre }}</h3>
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <Link v-for="r in p.rapports" :key="r.cle" :href="route('rapports.medicaux.show', { rapport: r.cle, ...parametres })" class="group flex flex-col rounded-2xl border border-secondary-200 bg-white p-5 shadow-sm transition-shadow hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600">
                    <h4 class="font-semibold text-secondary-900 group-hover:text-primary-700">{{ r.titre }}</h4>
                    <p class="text-sm text-secondary-500">{{ r.aide }}</p>
                    <dl class="mt-3 flex-1 divide-y divide-secondary-100"><Chiffre v-for="c in r.chiffres.slice(0, 4)" :key="c.nom" compact :chiffre="c" /></dl>
                    <span class="mt-3 text-sm font-semibold text-primary-600">Voir le rapport</span>
                </Link>
            </div>
        </section>
    </PageModule>
</template>
