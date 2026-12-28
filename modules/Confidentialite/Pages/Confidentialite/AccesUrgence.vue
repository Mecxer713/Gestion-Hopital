<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure } from '@/format';
import { peutRoute } from '@/droits';

defineProps({ acces: Object });
const colonnes = [{ key: 'created_at', label: 'Date' }, { key: 'user', label: 'Qui' }, { key: 'patient', label: 'Patient' }, { key: 'motif', label: 'Motif' }, { key: 'expire_le', label: 'Jusqu\'à' }];
</script>

<template>
    <PageModule titre="Accès d'urgence" sous-titre="Dossiers modifiés par un soignant hors de son service, avec le motif donné.">
        <Carte>
            <TableauSimple :colonnes="colonnes" :lignes="acces.data" vide="Aucun accès d'urgence.">
                <template #created_at="{ ligne }">{{ dateHeure(ligne.created_at) }}</template>
                <template #user="{ ligne }">{{ ligne.user?.name }}</template>
                <template #patient="{ ligne }"><component :is="peutRoute('patients.show') ? Link : 'span'" :href="route('patients.show', ligne.patient_id)" class="text-primary-600">{{ ligne.patient?.nom_pat }}</component> <span class="text-secondary-500">{{ ligne.patient?.num_dossier }}</span></template>
                <template #expire_le="{ ligne }">{{ dateHeure(ligne.expire_le) }}</template>
            </TableauSimple>
            <Pagination :page="acces" />
        </Carte>
    </PageModule>
</template>
