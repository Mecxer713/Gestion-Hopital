<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';
import Formulaire from './Partials/Formulaire.vue';

const props = defineProps({ ordonnance: Object, produits: Array, patient: Object });
const o = props.ordonnance;
const form = useForm({
    patient_id: o.patient_id,
    nom_medecin: o.nom_medecin,
    datedes: o.datedes.slice(0, 10),
    poids: o.poids ? Number(o.poids) : '',
    allergie_confirmee: false,
    valider: false,
    lignes: o.lignes.map((l) => ({
        produit_id: l.produit_id, medicament: l.medicament, dose: l.dose || '', frequence: l.frequence || '',
        duree: l.duree || '', quantite: l.quantite ?? '', instructions: l.instructions || '',
    })),
});
</script>

<template>
    <PageModule :titre="`Modifier ${ordonnance.num_ordonnance}`" :sous-titre="ordonnance.nom_malade" :retour="route('ordonnances.index')" largeur="max-w-5xl">
        <Formulaire v-bind="{ form, produits, patient }" @envoyer="form.put(route('ordonnances.update', ordonnance.id), { preserveScroll: true })" />
    </PageModule>
</template>
