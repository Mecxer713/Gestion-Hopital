<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import FormulaireEquipement from '@modules/Logistique/Components/FormulaireEquipement.vue';
import { peutRoute } from '@/droits';
import { aujourdhui, date } from '@/format';

const props = defineProps({ equipements: Object, a_faire: Array, services: Array, categories: Array, statuts: Array, outils: Object });
const form = useForm({ code: '', nom: '', categorie: props.categories[0], service_id: null, marque: '', modele: '', numero_serie: '', acquis_le: '', garantie_fin: '', entretien_mois: '', statut: props.statuts[0] });
</script>

<template>
    <PageModule titre="Équipements et maintenance" sous-titre="Le matériel de l'hôpital, ses pannes et ses entretiens.">
        <Carte v-if="a_faire.length" titre="À faire dans les 30 jours">
            <TableauSimple :colonnes="[{ key: 'prevue_le', label: 'Prévue' }, { key: 'equipement', label: 'Équipement' }, { key: 'type', label: 'Type' }, { key: 'description', label: 'Description' }]" :lignes="a_faire">
                <template #prevue_le="{ ligne }"><span :class="ligne.prevue_le < aujourdhui() ? 'font-semibold text-danger-700' : ''">{{ date(ligne.prevue_le) }}</span></template>
                <template #equipement="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('equipements.show', ligne.equipement_id)">{{ ligne.equipement?.nom }} ({{ ligne.equipement?.code }})</Link></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Inventaire">
            <TableauSimple :colonnes="[{ key: 'code', label: 'Code' }, { key: 'nom', label: 'Équipement' }, { key: 'categorie', label: 'Catégorie' }, { key: 'service', label: 'Service' }, { key: 'statut', label: 'État' }, { key: 'prochaine', label: 'Prochaine maintenance' }, { key: 'actions', label: '', droite: true }]" :page="equipements" :outils="outils" vide="Aucun équipement.">
                <template #nom="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('equipements.show', ligne.id)">{{ ligne.nom }}</Link></template>
                <template #service="{ ligne }">{{ ligne.service?.nom }}</template>
                <template #statut="{ ligne }"><span :class="ligne.statut === 'En panne' ? 'font-semibold text-danger-700' : ''">{{ ligne.statut }}</span></template>
                <template #prochaine="{ ligne }">{{ ligne.prochaine ? date(ligne.prochaine) : '' }}</template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('equipements.show', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
        <Carte v-if="peutRoute('equipements.store')" titre="Ajouter un équipement">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="form.post(route('equipements.store'))">
                <FormulaireEquipement v-bind="{ form, services, categories, statuts }" />
                <div class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="form.processing">Ajouter</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
