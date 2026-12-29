<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';

defineProps({ formulaires: Array });
const supprimer = (f) => confirm(`Supprimer « ${f.titre} » ? Les fiches déjà remplies sont conservées.`) && router.delete(route('formulaires.destroy', f.id), { preserveScroll: true });
const retablir = (f) => confirm(`Revenir à la version standard de « ${f.titre} » ? Vos adaptations de ce modèle seront perdues.`) && router.post(route('formulaires.retablir', f.id), {}, { preserveScroll: true });
</script>

<template>
    <PageModule titre="Fiches patient" sous-titre="Des modèles prêts à l'emploi. Adaptez-les à votre hôpital ou créez les vôtres.">
        <template #actions><Bouton :href="route('formulaires.create')">Nouvelle fiche</Bouton></template>
        <Carte>
            <TableauSimple :colonnes="[{ key: 'titre', label: 'Fiche' }, { key: 'questions', label: 'Questions', droite: true }, { key: 'clinique', label: 'Visible par' }, { key: 'origine', label: 'Origine' }, { key: 'actif', label: 'État' }, { key: 'actions', label: '', droite: true }]" :lignes="formulaires" vide="Aucune fiche.">
                <template #titre="{ ligne }"><component :is="peutRoute('formulaires.edit') ? Link : 'span'" class="font-medium text-primary-600" :href="route('formulaires.edit', ligne.id)">{{ ligne.titre }}</component><span class="block text-xs text-secondary-500">{{ ligne.description }}</span></template>
                <template #clinique="{ ligne }">{{ ligne.clinique ? 'Soignants' : 'Soignants et accueil' }}</template>
                <template #actif="{ ligne }">{{ ligne.actif ? 'Active' : 'Désactivée' }}</template>
                <template #actions="{ ligne }">
                    <BoutonLigne v-if="peutRoute('formulaires.edit')" action="modifier" :href="route('formulaires.edit', ligne.id)" />
                    <BoutonLigne v-if="ligne.origine === 'Standard adaptée' && peutRoute('formulaires.retablir')" action="retablir" titre="Rétablir le standard" @click="retablir(ligne)" />
                    <BoutonLigne v-if="!ligne.cle && peutRoute('formulaires.destroy')" action="supprimer" @click="supprimer(ligne)" />
                </template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
