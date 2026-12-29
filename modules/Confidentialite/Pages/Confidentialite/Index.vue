<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure } from '@/format';

defineProps({ acces: Object, outils: Object });
const colonnes = [{ key: 'le', label: 'Date' }, { key: 'acteur', label: 'Qui' }, { key: 'role', label: 'Rôle' }, { key: 'action', label: 'Action' }, { key: 'objet', label: 'Sur' }, { key: 'patient', label: 'Patient' }, { key: 'ip', label: 'Adresse IP' }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Accès aux dossiers" sous-titre="Chaque ouverture et chaque modification du dossier d'un patient. Ce journal ne peut pas être modifié.">
        <Carte>
            <TableauSimple :colonnes="colonnes" :page="acces" :outils="outils" vide="Aucun accès trouvé.">
                <template #le="{ ligne }">{{ dateHeure(ligne.le) }}</template>
                <template #patient="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('confidentialite.show', ligne.patient_id)">{{ ligne.patient?.nom_pat }}</Link> <span class="text-secondary-500">{{ ligne.patient?.num_dossier }}</span></template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('confidentialite.show', ligne.patient_id)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
