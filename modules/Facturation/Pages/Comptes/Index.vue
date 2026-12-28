<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { montant } from '@/format';

defineProps({ comptes: Object });
const colonnes = [{ key: 'patient', label: 'Patient' }, { key: 'compte', label: 'Compte ouvert' }, { key: 'actes', label: 'Actes', droite: true }, { key: 'totaux', label: 'Montant', droite: true }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Actes à facturer" sous-titre="Les actes faits dans les services arrivent ici d'eux-mêmes, avec le tarif qui leur correspond.">
        <Carte>
            <TableauSimple :colonnes="colonnes" :lignes="comptes.data" vide="Aucun acte en attente de facture.">
                <template #patient="{ ligne }"><span class="font-medium">{{ ligne.patient }}</span> <span class="text-secondary-500">{{ ligne.num_dossier }}</span></template>
                <template #actes="{ ligne }">{{ ligne.actes }}<span v-if="ligne.sans_prix" class="ml-2 rounded-full bg-warning-50 px-2 py-0.5 text-xs text-warning-700">{{ ligne.sans_prix }} sans prix</span></template>
                <template #totaux="{ ligne }">{{ ligne.totaux.map((t) => montant(t.total, t.devise)).join(' · ') }}</template>
                <template #actions="{ ligne }"><Bouton variante="neutre" :href="route('comptes.show', ligne.id)">Ouvrir le compte</Bouton></template>
            </TableauSimple>
            <Pagination :page="comptes" />
        </Carte>
    </PageModule>
</template>
