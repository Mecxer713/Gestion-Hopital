<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import Rejets from '@modules/Assurances/Components/Rejets.vue';
import { peutRoute } from '@/droits';
import { date, dateHeure, montant } from '@/format';

const props = defineProps({ releve: Object, lignes: Array, envois: Array, rejets: Array, connecte: Boolean });
const rejeter = (l) => { const motif = prompt(`Motif du refus de ${l.facture?.num_facture} donné par le payeur :`); if (motif) router.post(route('assurances.rejeter', props.releve.id), { ligne_id: l.id, motif }, { preserveScroll: true }); };
const transmettre = (canal) => {
    const reference = canal === 'Fichier' ? prompt('Le fichier a été remis au payeur. Référence de l\'envoi (facultatif) :') : '';
    if (reference !== null) router.post(route('assurances.transmettre', props.releve.id), { canal, reference }, { preserveScroll: true });
};
</script>

<template>
    <PageModule :titre="`Relevé ${releve.num_releve}`" :sous-titre="`${releve.payeur}, ${releve.periode}, ${montant(releve.montant, releve.devise)}, ${releve.statut.toLowerCase()}`" :retour="route('assurances.index')" largeur="max-w-5xl">
        <template #actions>
            <Bouton variante="neutre" externe :href="route('releves.pdf', releve.id)">PDF</Bouton>
            <Bouton variante="neutre" externe :href="route('assurances.fichier', [releve.id, 'csv'])">Fichier CSV</Bouton>
            <Bouton variante="neutre" externe :href="route('assurances.fichier', [releve.id, 'json'])">Fichier JSON</Bouton>
            <template v-if="releve.statut === 'Émis' && peutRoute('assurances.transmettre')"><Bouton v-if="connecte" @click="transmettre('Connexion')">Transmettre</Bouton><Bouton v-else @click="transmettre('Fichier')">Noter l'envoi</Bouton></template>
        </template>
        <Carte titre="Factures">
            <InputError :message="$page.props.errors.motif || $page.props.errors.url" />
            <TableauSimple :colonnes="[{ key: 'facture', label: 'Facture' }, { key: 'date', label: 'Date' }, { key: 'patient', label: 'Bénéficiaire' }, { key: 'montant', label: 'Part du payeur', droite: true }, { key: 'actions', label: '', droite: true }]" :lignes="lignes">
                <template #facture="{ ligne }">{{ ligne.facture?.num_facture }}</template>
                <template #date="{ ligne }">{{ date(ligne.facture?.date_facture) }}</template>
                <template #patient="{ ligne }">{{ ligne.facture?.nom_patient }}<span class="block text-xs text-secondary-500">{{ ligne.num_affilie }}</span></template>
                <template #montant="{ ligne }">{{ montant(ligne.montant, releve.devise) }}</template>
                <template #actions="{ ligne }"><Bouton v-if="releve.statut === 'Émis' && ligne.montant > 0 && peutRoute('assurances.rejeter')" variante="neutre" @click="rejeter(ligne)">Noter un rejet</Bouton></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Rejets"><Rejets :rejets="rejets" /></Carte>
        <Carte titre="Transmissions">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Date' }, { key: 'canal', label: 'Canal' }, { key: 'statut', label: 'Résultat' }, { key: 'reference', label: 'Référence' }, { key: 'user', label: 'Par' }]" :lignes="envois" vide="Pas encore transmis.">
                <template #created_at="{ ligne }">{{ dateHeure(ligne.created_at) }}</template>
                <template #statut="{ ligne }">{{ ligne.statut }}<span v-if="ligne.message" class="block text-xs text-danger-700">{{ ligne.message }}</span></template>
                <template #user="{ ligne }">{{ ligne.user?.name }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
