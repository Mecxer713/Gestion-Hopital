<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Champ from '@/Components/Champ.vue';

defineProps({ form: Object, services: Array, categories: Array, statuts: Array });
</script>

<template>
    <Champ id="code" v-model="form.code" label="Code d'inventaire" required :error="form.errors.code" />
    <Champ id="nom" v-model="form.nom" class="sm:col-span-2" label="Équipement" required :error="form.errors.nom" />
    <Champ id="categorie" v-model="form.categorie" type="select" label="Catégorie" :options="categories" :error="form.errors.categorie" />
    <Champ id="service_id" v-model="form.service_id" type="select" label="Service" :options="[{ value: null, label: 'Aucun' }, ...services]" :error="form.errors.service_id" />
    <Champ id="marque" v-model="form.marque" label="Marque" :error="form.errors.marque" />
    <Champ id="modele" v-model="form.modele" label="Modèle" :error="form.errors.modele" />
    <Champ id="numero_serie" v-model="form.numero_serie" label="N° de série" :error="form.errors.numero_serie" />
    <Champ id="acquis_le" v-model="form.acquis_le" type="date" label="Acquis le" :error="form.errors.acquis_le" />
    <Champ id="garantie_fin" v-model="form.garantie_fin" type="date" label="Fin de garantie" :error="form.errors.garantie_fin" />
    <Champ id="entretien_mois" v-model="form.entretien_mois" type="number" min="1" max="120" label="Entretien tous les (mois)" aide="Se replanifie seul." :error="form.errors.entretien_mois" />
    <Champ id="statut" v-model="form.statut" type="select" label="État" :options="statuts" :error="form.errors.statut" />
</template>
