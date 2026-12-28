<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import { date } from '@/format';

const props = defineProps({ semaine: String, interventions: Array, salles: Array });
const iso = (decalage) => { const d = new Date(`${props.semaine}T12:00:00`); d.setDate(d.getDate() + decalage); return d.toLocaleDateString('sv-SE'); };
const jours = computed(() => Array.from({ length: 7 }, (_, i) => iso(i)));
const aller = (decalage) => router.get(route('bloc.index'), { semaine: iso(decalage) }, { preserveState: true });
// Une salle fermée garde sa ligne tant qu'elle a des interventions dans la semaine.
const lignes = computed(() => {
    const s = new Map(props.salles.map((x) => [x.id, x]));
    props.interventions.forEach((i) => s.set(i.salle_id, i.salle));
    return [...s.values()];
});
const du = (salle, jour) => props.interventions.filter((i) => i.salle_id === salle.id && i.debut.startsWith(jour));
const teintes = { Programmée: 'border-primary-200 bg-primary-50', 'En cours': 'border-warning-300 bg-warning-50', Terminée: 'border-emerald-200 bg-emerald-50', Annulée: 'border-secondary-200 bg-secondary-50 line-through opacity-60' };
</script>

<template>
    <PageModule titre="Bloc opératoire" :sous-titre="`Semaine du ${date(semaine)}`">
        <template #actions>
            <Bouton variante="neutre" @click="aller(-7)">Semaine précédente</Bouton><Bouton variante="neutre" @click="aller(7)">Semaine suivante</Bouton>
            <Bouton variante="neutre" :href="route('salles-bloc.index')">Salles</Bouton><Bouton :href="route('bloc.create')">Programmer</Bouton>
        </template>
        <Carte>
            <p v-if="!lignes.length" class="text-sm text-secondary-500">Ajoutez d'abord une salle d'opération.</p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[900px] table-fixed text-sm">
                    <thead><tr><th class="w-28 p-2 text-left font-semibold text-secondary-700">Salle</th><th v-for="j in jours" :key="j" class="p-2 text-left font-semibold text-secondary-700">{{ new Date(`${j}T12:00:00`).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' }) }}</th></tr></thead>
                    <tbody>
                        <tr v-for="s in lignes" :key="s.id" class="border-t border-secondary-100 align-top">
                            <th class="p-2 text-left font-medium text-secondary-900">{{ s.nom }}</th>
                            <td v-for="j in jours" :key="j" class="space-y-2 p-2">
                                <Link v-for="i in du(s, j)" :key="i.id" :href="route('bloc.show', i.id)" class="block rounded-lg border p-2 text-xs hover:shadow" :class="teintes[i.statut]">
                                    <strong>{{ i.debut.slice(11, 16) }} à {{ i.fin.slice(11, 16) }}</strong><span v-if="i.urgente" class="ml-1 font-semibold text-danger-700">Urgent</span>
                                    <span class="block break-words">{{ i.intitule }}</span><span class="block break-words text-secondary-600">{{ i.patient?.nom_pat }}, {{ i.chirurgien?.name }}</span>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Carte>
    </PageModule>
</template>
