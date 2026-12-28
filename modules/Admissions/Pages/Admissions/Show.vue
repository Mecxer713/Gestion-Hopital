<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import FormulaireVisite from '@modules/Admissions/Components/FormulaireVisite.vue';
import { peutRoute } from '@/droits';
import { dateHeure } from '@/format';

const props = defineProps({ visite: Object, compte: Object, issues: Array, types: Array, modes: Array, services: Array, medecins: Array });
const v = props.visite;
const ouverte = () => props.visite.statut === 'En cours';
const form = useForm({ type: v.type, service_id: v.service_id, medecin_id: v.medecin_id, motif: v.motif, mode_arrivee: v.mode_arrivee, accompagnant: v.accompagnant || '' });
const sortie = useForm({ issue: '' });
const annuler = () => confirm('Annuler cette visite ? À utiliser pour une erreur de saisie.') && router.patch(route('admissions.annuler', v.id));
</script>

<template>
    <PageModule :titre="`Visite ${visite.numero}`" :sous-titre="`${visite.patient.nom_pat}, dossier ${visite.patient.num_dossier}`" :retour="route('admissions.index')" largeur="max-w-4xl">
        <template #actions>
            <Imprimer type="visite" :id="visite.id" texte="Étiquette" />
            <Bouton variante="neutre" :href="route('patients.show', visite.patient.id)">Dossier du patient</Bouton>
            <Bouton v-if="route().has('hebergements.create') && ouverte()" variante="neutre" :href="route('hebergements.create')">Hospitaliser</Bouton>
            <Bouton v-if="ouverte() && peutRoute('admissions.annuler')" variante="neutre" @click="annuler">Annuler la visite</Bouton>
        </template>
        <Carte>
            <p class="text-sm text-secondary-700">Arrivée le {{ dateHeure(visite.arrivee_le) }}. <template v-if="visite.sortie_le">{{ visite.statut }} le {{ dateHeure(visite.sortie_le) }}<template v-if="visite.issue"> : {{ visite.issue }}</template>.</template></p>
            <p v-if="compte" class="mt-2 flex flex-wrap items-center gap-3 text-sm text-secondary-700">Compte {{ compte.numero }}, {{ compte.en_attente }} acte(s) à facturer. <Bouton variante="neutre" :href="route('comptes.show', visite.patient.id)">Ouvrir le compte</Bouton></p>
        </Carte>
        <Carte titre="Visite" aide="Changez le service ou le médecin pour un transfert interne.">
            <form @submit.prevent="form.put(route('admissions.update', visite.id), { preserveScroll: true })">
                <fieldset class="grid items-start gap-5 sm:grid-cols-3" :disabled="!ouverte() || !peutRoute('admissions.update')">
                    <FormulaireVisite :form="form" :types="types" :modes="modes" :services="services" :medecins="medecins" />
                    <div v-if="ouverte() && peutRoute('admissions.update')" class="flex justify-end sm:col-span-3"><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
                </fieldset>
            </form>
        </Carte>
        <Carte v-if="ouverte() && peutRoute('admissions.sortie')" titre="Sortie">
            <form class="flex flex-wrap items-start gap-4" @submit.prevent="sortie.post(route('admissions.sortie', visite.id), { preserveScroll: true })">
                <Champ id="issue" v-model="sortie.issue" type="select" label="Issue" required :options="[{ value: '', label: 'Choisir' }, ...issues]" :error="sortie.errors.issue" />
                <Bouton class="mt-7" type="submit" :disabled="sortie.processing">Enregistrer la sortie</Bouton>
            </form>
            <InputError :message="sortie.errors.visite" />
        </Carte>
    </PageModule>
</template>
