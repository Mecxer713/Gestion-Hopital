<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';
import Formulaire from './Partials/Formulaire.vue';

const props = defineProps({ facture: Object, devises: Array, tarifs: Array, categories: Array, patient: Object });
const f = props.facture;
const actifs = new Set(props.tarifs.map((t) => t.id));

const form = useForm({
    date_facture: f.date_facture.slice(0, 10),
    patient_id: f.patient_id,
    nom_patient: f.patient_id ? '' : f.nom_patient,
    devise: f.devise,
    convention: !f.patient_id || Number(f.part_entreprise) > 0 || !props.patient?.payeurs?.length,
    lignes: f.lignes.map((l) => ({
        // Un tarif retiré depuis devient une ligne libre au même prix.
        tarif_id: actifs.has(l.tarif_id) ? l.tarif_id : null,
        categorie: l.categorie,
        libelle: l.libelle,
        quantite: Number(l.quantite),
        prix_unitaire: Number(l.prix_brut ?? l.prix_unitaire),
    })),
});
</script>

<template>
    <PageModule :titre="`Modifier ${facture.num_facture}`" :retour="route('factures.show', facture.id)" largeur="max-w-6xl">
        <Formulaire v-bind="{ form, devises, tarifs, categories, patient }" :annuler="route('factures.show', facture.id)" @envoyer="form.put(route('factures.update', facture.id))" />
    </PageModule>
</template>
