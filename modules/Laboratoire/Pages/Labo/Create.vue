<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';

const props = defineProps({ patient: Object, modeles: Array, types: Array, medecin: String });
const form = useForm({ patient_id: props.patient?.id ?? null, modele_examen_id: null, type_examen: props.types[0], medecin_prescripteur: props.medecin, description: '', statut: 'En attente' });
const choisirModele = () => {
    const modele = props.modeles.find((m) => m.id === form.modele_examen_id);
    if (modele) form.type_examen = modele.type_examen;
};
</script>

<template>
    <PageModule titre="Nouvel examen" sous-titre="Le numéro est attribué automatiquement." :retour="route('labo.index')" largeur="max-w-3xl">
        <form class="space-y-6" @submit.prevent="form.post(route('labo.store'))">
            <Carte>
                <div class="grid gap-5 sm:grid-cols-2">
                    <PatientSelect v-model="form.patient_id" class="sm:col-span-2" :initial="patient" :error="form.errors.patient_id" />
                    <Champ id="modele" v-model="form.modele_examen_id" type="select" label="Modèle d'examen" :options="[{ value: null, label: 'Sans modèle' }, ...modeles.map((m) => ({ value: m.id, label: m.nom }))]" aide="Le modèle prépare les paramètres et leurs valeurs de référence." :error="form.errors.modele_examen_id" @change="choisirModele" />
                    <Champ id="type_examen" v-model="form.type_examen" type="select" label="Type" :options="types" :error="form.errors.type_examen" />
                    <Champ id="medecin_prescripteur" v-model="form.medecin_prescripteur" class="sm:col-span-2" label="Médecin prescripteur" :error="form.errors.medecin_prescripteur" />
                    <Champ id="description" v-model="form.description" class="sm:col-span-2" type="textarea" label="Remarques" :error="form.errors.description" />
                </div>
            </Carte>
            <div class="flex justify-end gap-3">
                <Bouton variante="neutre" :href="route('labo.index')">Annuler</Bouton>
                <Bouton type="submit" :disabled="form.processing">Créer l'examen</Bouton>
            </div>
        </form>
    </PageModule>
</template>
