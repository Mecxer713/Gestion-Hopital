<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';
import Formulaire from './Partials/Formulaire.vue';

const props = defineProps({ patient: Object, groupes_sanguins: Array, champs: Array, entreprises: Array });
const p = props.patient;

const form = useForm({
    nom_pat: p.nom_pat,
    // Une date estimée à partir de l'âge n'est pas une vraie date de naissance.
    date_naissance: p.date_naissance_estimee ? '' : (p.date_naissance || ''),
    age_pat: p.age_pat,
    sexe: p.sexe, ins: p.ins || '', ins_verifie_le: p.ins_verifie_le || '', tel_pat: p.tel_pat, email: p.email || '', adresse_pat: p.adresse_pat,
    groupe_sanguin: p.groupe_sanguin ?? null, allergies: p.allergies || '', antecedents: p.antecedents || '',
    contact_urgence_nom: p.contact_urgence_nom || '', contact_urgence_tel: p.contact_urgence_tel || '',
    complement: { ...p.complement },
    type_pat: p.type_pat, entreprise_id: p.entreprise_id ?? null,
});
</script>

<template>
    <PageModule :titre="`Modifier ${patient.nom_pat}`" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-4xl">
        <Formulaire :form="form" :groupes-sanguins="groupes_sanguins" :champs="champs" :entreprises="entreprises" :annuler="route('patients.show', patient.id)" @envoyer="form.put(route('patients.update', patient.id))" />
    </PageModule>
</template>
