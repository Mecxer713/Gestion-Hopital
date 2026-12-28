<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Bouton from '@/Components/Bouton.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';

defineProps({ form: Object, salles: Array, medecins: Array, personnel: Array, types: Array, anesthesies: Array, fonctions: Array });
const choix = (liste, vide = 'Choisir') => [{ value: null, label: vide }, ...liste];
</script>

<template>
    <Champ id="intitule" v-model="form.intitule" class="sm:col-span-2" label="Intervention" required :error="form.errors.intitule" />
    <Champ id="type" v-model="form.type" type="select" label="Spécialité" :options="types" :error="form.errors.type" />
    <Champ id="anesthesie" v-model="form.anesthesie" type="select" label="Anesthésie" :options="choix(anesthesies, 'À décider')" :error="form.errors.anesthesie" />
    <Champ id="salle_id" v-model="form.salle_id" type="select" label="Salle" required :options="choix(salles)" :error="form.errors.salle_id" />
    <Champ id="chirurgien_id" v-model="form.chirurgien_id" type="select" label="Chirurgien" required :options="choix(medecins)" :error="form.errors.chirurgien_id" />
    <Champ id="debut" v-model="form.debut" type="datetime-local" label="Date et heure" required :error="form.errors.debut" />
    <Champ id="duree" v-model="form.duree" type="number" min="10" max="1440" label="Durée prévue (minutes)" required :error="form.errors.duree" />
    <label class="flex items-center gap-3 text-sm text-secondary-700 sm:col-span-4"><input v-model="form.urgente" type="checkbox" class="rounded border-secondary-300 text-primary-600">Intervention urgente</label>
    <fieldset class="space-y-3 sm:col-span-4">
        <legend class="text-sm font-medium text-secondary-900">Équipe</legend>
        <div v-for="(m, i) in form.equipe" :key="i" class="grid items-end gap-3 sm:grid-cols-5">
            <Champ :id="`membre_${i}`" v-model="m.user_id" class="sm:col-span-2" type="select" label="Personne" :options="choix(personnel)" :error="form.errors[`equipe.${i}.user_id`]" />
            <Champ :id="`fonction_${i}`" v-model="m.fonction" class="sm:col-span-2" type="select" label="Fonction" :options="fonctions" :error="form.errors[`equipe.${i}.fonction`]" />
            <Bouton variante="neutre" @click="form.equipe.splice(i, 1)">Retirer</Bouton>
        </div>
        <Bouton variante="neutre" @click="form.equipe.push({ user_id: null, fonction: fonctions[1] })">Ajouter une personne</Bouton>
        <InputError :message="form.errors.equipe" />
    </fieldset>
</template>
