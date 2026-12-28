<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure } from '@/format';

const props = defineProps({ patient: Object, objets: Array, modes: Array, historique: Array, acces: Array, copie: Boolean });
const form = useForm({ objet: props.objets[0].cle, accorde: true, mode: props.modes[0], note: '' });
const libelle = (cle) => props.objets.find((o) => o.cle === cle)?.libelle || cle;
const choix = (v) => ({ true: 'Accepté', false: 'Refusé' }[v] || 'Pas encore demandé');
</script>

<template>
    <PageModule :titre="`Confidentialité : ${patient.nom_pat}`" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-5xl">
        <template v-if="copie" #actions>
            <Bouton variante="neutre" externe :href="route('confidentialite.copie', { patient: patient.id, format: 'json' })">Copie JSON</Bouton>
            <Bouton externe :href="route('confidentialite.copie', patient.id)">Copie du dossier (PDF)</Bouton>
        </template>
        <Carte titre="Choix du patient">
            <dl class="mb-6 grid gap-3 sm:grid-cols-2">
                <div v-for="o in objets" :key="o.cle" class="flex items-center justify-between gap-3 rounded-xl bg-secondary-50 px-4 py-3 text-sm">
                    <dt class="text-secondary-700">{{ o.libelle }}</dt>
                    <dd class="whitespace-nowrap font-semibold" :class="o.accorde === false ? 'text-danger-700' : o.accorde ? 'text-emerald-700' : 'text-secondary-500'">{{ choix(o.accorde) }}</dd>
                </div>
            </dl>
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="form.post(route('confidentialite.store', patient.id), { preserveScroll: true, onSuccess: () => form.reset('note') })">
                <Champ id="objet" v-model="form.objet" class="sm:col-span-2" type="select" label="Objet" :options="objets.map((o) => ({ value: o.cle, label: o.libelle }))" />
                <Champ id="accorde" v-model="form.accorde" type="select" label="Choix" :options="[{ value: true, label: 'Accepte' }, { value: false, label: 'Refuse' }]" />
                <Champ id="mode" v-model="form.mode" type="select" label="Recueilli" :options="modes" />
                <Champ id="note" v-model="form.note" class="sm:col-span-3" label="Remarque" :error="form.errors.note" />
                <Bouton class="mt-7" type="submit" :disabled="form.processing">Enregistrer</Bouton>
            </form>
        </Carte>
        <Carte titre="Historique des choix">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Date' }, { key: 'objet', label: 'Objet' }, { key: 'accorde', label: 'Choix' }, { key: 'mode', label: 'Recueilli' }, { key: 'user', label: 'Par' }, { key: 'note', label: 'Remarque' }]" :lignes="historique" vide="Aucun choix enregistré.">
                <template #created_at="{ ligne }">{{ dateHeure(ligne.created_at) }}</template>
                <template #objet="{ ligne }">{{ libelle(ligne.objet) }}</template>
                <template #accorde="{ ligne }">{{ choix(ligne.accorde) }}</template>
                <template #user="{ ligne }">{{ ligne.user?.name }}</template>
            </TableauSimple>
        </Carte>
        <Carte v-if="acces" titre="Qui a ouvert ce dossier" aide="Les 200 derniers accès.">
            <TableauSimple :colonnes="[{ key: 'le', label: 'Date' }, { key: 'acteur', label: 'Qui' }, { key: 'action', label: 'Action' }, { key: 'objet', label: 'Sur' }, { key: 'ip', label: 'Adresse IP' }]" :lignes="acces" vide="Aucun accès enregistré.">
                <template #le="{ ligne }">{{ dateHeure(ligne.le) }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
