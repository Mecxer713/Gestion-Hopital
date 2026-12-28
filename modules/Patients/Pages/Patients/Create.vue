<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';
import Formulaire from './Partials/Formulaire.vue';

defineProps({ groupes_sanguins: Array, champs: Array, entreprises: Array });

const form = useForm({
    nom_pat: '', date_naissance: '', age_pat: '', sexe: null, ins: '', ins_verifie_le: '', tel_pat: '', email: '', adresse_pat: '',
    groupe_sanguin: null, allergies: '', antecedents: '', contact_urgence_nom: '', contact_urgence_tel: '',
    type_pat: 'Privé', entreprise_id: null, complement: {},
});
</script>

<template>
    <PageModule titre="Nouveau patient" sous-titre="Le numéro de dossier est attribué automatiquement." :retour="route('patients.index')" largeur="max-w-4xl">
        <Formulaire :form="form" :groupes-sanguins="groupes_sanguins" :champs="champs" :entreprises="entreprises" :annuler="route('patients.index')" @envoyer="form.post(route('patients.store'))" />
    </PageModule>
</template>
