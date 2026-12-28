<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import Graphique from '@/Components/Graphique.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { date, montant } from '@/format';

const props = defineProps({ mois: String, rapport: Object });
const choisi = ref(props.mois);
const changer = () => choisi.value && router.get(route('rapports.index'), { mois: choisi.value }, { preserveState: true, preserveScroll: true });
/** Un graphique par devise : on ne les additionne jamais. */
const parDevise = (lignes, nom, titre) => [...new Set((lignes || []).map((l) => l.devise))].map((devise) => {
    const choisies = lignes.filter((l) => l.devise === devise);
    return { type: 'classement', titre: `${titre} (${devise})`, unite: devise, etiquettes: choisies.map((l) => l[nom]), series: [{ nom: 'Montant', valeurs: choisies.map((l) => l.total) }] };
});
const graphiques = computed(() => [
    ...(props.rapport.activite ? [{ type: 'classement', titre: 'Activité du mois', etiquettes: Object.keys(props.rapport.activite), series: [{ nom: 'Nombre', valeurs: Object.values(props.rapport.activite) }] }] : []),
    ...parDevise(props.rapport.facture_par_service, 'service', 'Facturé par service'),
    ...parDevise(props.rapport.encaisse_par_mode, 'mode', 'Encaissé par mode'),
]);
const total = [{ key: 'total', label: 'Montant', droite: true }];
const reste = [{ key: 'nombre', label: 'Nombre', droite: true }, { key: 'total', label: 'Reste dû', droite: true }];
</script>

<template>
    <PageModule titre="Rapport mensuel" sous-titre="Chaque devise est comptée séparément.">
        <template #actions>
            <Champ id="mois" v-model="choisi" type="month" label="Mois" @change="changer" />
            <Bouton class="self-end" variante="neutre" externe :href="route('rapports.export', { mois })">Exporter en Excel</Bouton>
        </template>

        <div v-if="rapport.activite" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div v-for="(nombre, nom) in rapport.activite" :key="nom" class="rounded-2xl border border-secondary-200 bg-white p-4">
                <p class="text-sm text-secondary-500">{{ nom }}</p>
                <p class="text-2xl font-bold tabular-nums text-secondary-900">{{ nombre }}</p>
            </div>
        </div>

        <div v-if="graphiques.length" class="grid gap-5 lg:grid-cols-2"><Graphique v-for="g in graphiques" :key="g.titre" :graphique="g" /></div>

        <div v-if="rapport.facture_par_service" class="grid gap-6 lg:grid-cols-2">
            <Carte titre="Facturé par service" aide="Factures du mois, hors annulées.">
                <TableauSimple :colonnes="[{ key: 'service', label: 'Service' }, ...total]" :lignes="rapport.facture_par_service" vide="Aucune facture ce mois-ci.">
                    <template #total="{ ligne }">{{ montant(ligne.total, ligne.devise) }}</template>
                </TableauSimple>
            </Carte>
            <Carte titre="Encaissé par mode" aide="Argent reçu pendant le mois. « Reprise » : factures payées avant le suivi des paiements.">
                <TableauSimple :colonnes="[{ key: 'mode', label: 'Mode' }, { key: 'nombre', label: 'Paiements', droite: true }, ...total]" :lignes="rapport.encaisse_par_mode" vide="Aucun encaissement ce mois-ci.">
                    <template #total="{ ligne }">{{ montant(ligne.total, ligne.devise) }}</template>
                </TableauSimple>
            </Carte>
        </div>

        <Carte v-if="rapport.occupation" titre="Occupation des lits" aide="Calculée avec le nombre de lits actuel.">
            <p v-if="rapport.occupation.taux !== null" class="text-secondary-800"><strong class="text-2xl">{{ rapport.occupation.taux }} %</strong> · {{ rapport.occupation.nuits_occupees }} nuits occupées sur {{ rapport.occupation.nuits_possibles }} possibles ({{ rapport.occupation.lits }} lits)</p>
            <p v-else class="text-sm text-secondary-500">Aucun lit enregistré, ou mois à venir.</p>
        </Carte>

        <Carte v-if="rapport.impayes" titre="Impayés à ce jour">
            <div class="mb-6 grid gap-6 lg:grid-cols-2">
                <div><h4 class="text-sm font-medium text-secondary-700">Patients</h4><TableauSimple :colonnes="reste" :lignes="rapport.impayes.patients" vide="Aucun impayé."><template #total="{ ligne }">{{ montant(ligne.total, ligne.devise) }}</template></TableauSimple></div>
                <div><h4 class="text-sm font-medium text-secondary-700">Payeurs, relevés non réglés</h4><TableauSimple :colonnes="reste" :lignes="rapport.impayes.entreprises" vide="Aucun relevé en attente."><template #total="{ ligne }">{{ montant(ligne.total, ligne.devise) }}</template></TableauSimple></div>
            </div>
            <h4 class="text-sm font-medium text-secondary-700">Les 100 plus anciennes factures à régler</h4>
            <TableauSimple :colonnes="[{ key: 'date_facture', label: 'Date' }, { key: 'num_facture', label: 'Facture' }, { key: 'nom_patient', label: 'Patient' }, { key: 'jours', label: 'Jours', droite: true }, { key: 'solde', label: 'Reste dû', droite: true }]" :lignes="rapport.impayes.factures" vide="Aucune facture à régler.">
                <template #date_facture="{ ligne }">{{ date(ligne.date_facture) }}</template>
                <template #num_facture="{ ligne }"><component :is="peutRoute('factures.show') ? Link : 'span'" class="text-primary-600" :href="route('factures.show', ligne.id)">{{ ligne.num_facture }}</component></template>
                <template #solde="{ ligne }">{{ montant(ligne.solde, ligne.devise) }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
