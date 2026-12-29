<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { peut } from '@/droits';
import { Link, router } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, teinte } from '@/format';

defineProps({ diagnostics: Object, outils: Object });
const medecin = peut('DIAGNOSTICS:CREATE');
const admin = peut('CODES_DIAGNOSTIC:READ');
const retirer = (d) => {
    if (confirm(`Retirer « ${d.code.libelle} » du dossier de ${d.patient?.nom_pat} ?`)) router.delete(route('diagnostics.destroy', d.id), { preserveScroll: true });
};
const colonnes = [{ key: 'date', label: 'Date' }, { key: 'patient', label: 'Patient' }, { key: 'code', label: 'Diagnostic' }, { key: 'certitude', label: 'Certitude' }, { key: 'auteur', label: 'Médecin' }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Diagnostics" sous-titre="Codés d'après la CIM-10 de l'OMS.">
        <template #actions>
            <Bouton v-if="admin" variante="neutre" :href="route('diagnostics.catalogue')">Catalogue des codes</Bouton>
            <Bouton variante="neutre" :href="route('diagnostics.rapport')">Rapport sanitaire</Bouton>
            <Bouton v-if="medecin" :href="route('diagnostics.create')">Nouveau diagnostic</Bouton>
        </template>
        <Carte>
            <TableauSimple :colonnes="colonnes" :page="diagnostics" :outils="outils" vide="Aucun diagnostic.">
                <template #date="{ ligne }">{{ date(ligne.date) }}</template>
                <template #patient="{ ligne }"><Link v-if="ligne.patient" class="text-primary-600 hover:underline" :href="route('patients.show', ligne.patient.id)">{{ ligne.patient.nom_pat }}</Link></template>
                <template #code="{ ligne }"><strong>{{ ligne.code.code }}</strong> {{ ligne.code.libelle }} <span v-if="ligne.code.a_declarer" class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">À déclarer</span></template>
                <template #certitude="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.certitude)">{{ ligne.certitude }}</span></template>
                <template #auteur="{ ligne }">{{ ligne.auteur?.name }}</template>
                <template #actions="{ ligne }">
                    <BoutonLigne v-if="peut('DIAGNOSTICS:VALIDATE') && ligne.certitude === 'Suspecté'" action="valider" titre="Confirmer" @click="router.patch(route('diagnostics.confirmer', ligne.id), {}, { preserveScroll: true })" />
                    <BoutonLigne v-if="peut('DIAGNOSTICS:DELETE')" action="supprimer" titre="Retirer" @click="retirer(ligne)" />
                </template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
