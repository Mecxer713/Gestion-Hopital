<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { date } from '@/format';

const props = defineProps({ conges: Object, solde: Object, types: Array, personnes: Array, moi: Number });
const form = useForm({ user_id: props.moi, type: props.types[0], du: '', au: '', motif: '' });
const decider = (c, accorde) => {
    const reponse = accorde ? null : prompt('Pourquoi refuser cette demande ?');
    if (accorde || reponse) router.patch(route('conges.decider', c.id), { accorde, reponse }, { preserveScroll: true });
};
const annuler = (c) => confirm('Annuler ce congé ? L\'absence sera retirée du planning.') && router.delete(route('conges.annuler', c.id), { preserveScroll: true });
const annulable = (c) => ['Demandé', 'Accordé'].includes(c.statut) && (c.user_id === props.moi || peutRoute('conges.decider'));
const colonnes = [{ key: 'user', label: 'Personne' }, { key: 'type', label: 'Type' }, { key: 'du', label: 'Période' }, { key: 'motif', label: 'Motif' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Congés" sous-titre="Un congé accordé place l'absence au planning : plus aucun rendez-vous ni intervention sur ces jours.">
        <p v-if="solde" class="text-sm text-secondary-700">Votre congé annuel : {{ solde.droit }} jours, {{ solde.pris }} pris, <strong>{{ solde.reste }} restants</strong>.</p>
        <Carte v-if="peutRoute('conges.store')" titre="Demander un congé">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="form.post(route('conges.store'), { preserveScroll: true, onSuccess: () => form.reset() })">
                <Champ v-if="personnes.length" id="user_id" v-model="form.user_id" type="select" label="Personne" :options="personnes" :error="form.errors.user_id" />
                <Champ id="type" v-model="form.type" type="select" label="Type" :options="types" :error="form.errors.type" />
                <Champ id="du" v-model="form.du" type="date" label="Premier jour" required :error="form.errors.du" />
                <Champ id="au" v-model="form.au" type="date" label="Dernier jour" required :min="form.du" :error="form.errors.au" />
                <Champ id="motif" v-model="form.motif" class="sm:col-span-3" label="Motif (facultatif)" :error="form.errors.motif" />
                <Bouton class="mt-7" type="submit" :disabled="form.processing">Envoyer la demande</Bouton>
            </form>
        </Carte>
        <Carte titre="Demandes">
            <TableauSimple :colonnes="colonnes" :lignes="conges.data" vide="Aucune demande.">
                <template #user="{ ligne }">{{ ligne.user?.name }}</template>
                <template #du="{ ligne }">{{ date(ligne.du) }} au {{ date(ligne.au) }}, {{ ligne.jours }} j</template>
                <template #statut="{ ligne }">{{ ligne.statut }}<span v-if="ligne.decide_par" class="block text-xs text-secondary-500">par {{ ligne.decide_par.name }}<template v-if="ligne.reponse"> : {{ ligne.reponse }}</template></span></template>
                <template #actions="{ ligne }">
                    <span class="inline-flex gap-2">
                        <template v-if="ligne.statut === 'Demandé' && ligne.user_id !== moi && peutRoute('conges.decider')"><Bouton @click="decider(ligne, true)">Accorder</Bouton><Bouton variante="neutre" @click="decider(ligne, false)">Refuser</Bouton></template>
                        <Bouton v-if="annulable(ligne)" variante="neutre" @click="annuler(ligne)">Annuler</Bouton>
                    </span>
                </template>
            </TableauSimple>
            <Pagination :page="conges" />
        </Carte>
    </PageModule>
</template>
