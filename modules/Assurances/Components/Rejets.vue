<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import InputError from '@/Components/InputError.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { montant } from '@/format';

defineProps({ rejets: Array });
const textes = { Contesté: 'Contester ce rejet auprès du payeur ?', 'Finalement remboursé': 'Le payeur accepte finalement de rembourser ?', 'Refacturé au patient': 'Faire payer cette part au patient ? Le relevé sera diminué d\'autant.' };
const resoudre = (r, statut) => confirm(textes[statut]) && router.patch(route('assurances.resoudre', r.id), { statut }, { preserveScroll: true });
</script>

<template>
    <InputError :message="$page.props.errors.rejet || $page.props.errors.facture" />
    <TableauSimple :colonnes="[{ key: 'facture', label: 'Facture' }, { key: 'motif', label: 'Motif du refus' }, { key: 'montant', label: 'Montant', droite: true }, { key: 'statut', label: 'Suivi' }, { key: 'actions', label: '', droite: true }]" :lignes="rejets" vide="Aucun rejet.">
        <template #facture="{ ligne }">{{ ligne.facture?.num_facture }}<span class="block text-xs text-secondary-500">{{ ligne.facture?.nom_patient }} {{ ligne.releve?.entreprise?.nom_entrep }}</span></template>
        <template #montant="{ ligne }">{{ montant(ligne.montant, ligne.devise) }}</template>
        <template #actions="{ ligne }">
            <span v-if="['À traiter', 'Contesté'].includes(ligne.statut) && peutRoute('assurances.resoudre')" class="inline-flex flex-wrap justify-end gap-2">
                <Bouton v-if="ligne.statut === 'À traiter'" variante="neutre" @click="resoudre(ligne, 'Contesté')">Contester</Bouton>
                <Bouton v-else variante="neutre" @click="resoudre(ligne, 'Finalement remboursé')">Accepté par le payeur</Bouton>
                <Bouton variante="neutre" @click="resoudre(ligne, 'Refacturé au patient')">Refacturer au patient</Bouton>
            </span>
        </template>
    </TableauSimple>
</template>
