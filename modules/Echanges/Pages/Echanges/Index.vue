<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { aujourdhui, date, dateHeure } from '@/format';

const props = defineProps({ clients: Array, ressources: Array, adresse: String });
const noms = { Condition: 'Diagnostics', DiagnosticReport: 'Comptes rendus', Encounter: 'Consultations et séjours', MedicationRequest: 'Médicaments prescrits', Observation: 'Résultats de laboratoire', Patient: 'Identité des patients' };
const dansUnAn = `${Number(aujourdhui().slice(0, 4)) + 1}${aujourdhui().slice(4).replace('-02-29', '-02-28')}`;
const form = useForm({ nom: '', ressources: ['Patient'], expire_le: dansUnAn });
const couper = (c) => {
    if (confirm(`Couper l'accès de ${c.nom} ? Ce logiciel ne pourra plus rien lire.`)) router.delete(route('echanges.destroy', c.id), { preserveScroll: true });
};
const etat = (c) => (c.revoque_le ? 'Coupé' : c.expire_le && c.expire_le < aujourdhui() ? 'Expiré' : 'Actif');
</script>

<template>
    <PageModule titre="Échanges de données" sous-titre="Les logiciels autorisés à lire vos dossiers, au format international FHIR.">
        <div v-if="$page.props.flash?.identifiants?.jeton" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">
            <p class="font-bold">Copiez ce jeton maintenant, il ne sera plus affiché.</p>
            <p class="mt-2 select-all break-all font-mono">{{ $page.props.flash.identifiants.jeton }}</p>
        </div>
        <Carte titre="Accès">
            <TableauSimple :colonnes="[{ key: 'nom', label: 'Logiciel' }, { key: 'ressources', label: 'Peut lire' }, { key: 'expire_le', label: 'Jusqu\'au' }, { key: 'utilise_le', label: 'Dernier appel' }, { key: 'etat', label: 'État' }, { key: 'actions', label: '', droite: true }]" :lignes="clients" vide="Aucun logiciel n'a accès à vos données.">
                <template #ressources="{ ligne }">{{ ligne.ressources.map((r) => noms[r] || r).join(', ') }}</template>
                <template #expire_le="{ ligne }">{{ date(ligne.expire_le) }}</template>
                <template #utilise_le="{ ligne }">{{ dateHeure(ligne.utilise_le) || 'Jamais' }}</template>
                <template #etat="{ ligne }">{{ etat(ligne) }}</template>
                <template #actions="{ ligne }"><BoutonLigne v-if="!ligne.revoque_le" action="annuler" titre="Couper l'accès" @click="couper(ligne)" /></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Autoriser un logiciel" aide="Donnez seulement ce dont il a besoin. Les patients qui refusent le partage sont toujours exclus.">
            <form class="grid items-start gap-5 sm:grid-cols-2" @submit.prevent="form.post(route('echanges.store'), { preserveScroll: true, onSuccess: () => form.reset() })">
                <Champ id="nom" v-model="form.nom" label="Nom du logiciel ou du partenaire" required :error="form.errors.nom" />
                <Champ id="expire_le" v-model="form.expire_le" type="date" label="Valable jusqu'au" required :error="form.errors.expire_le" />
                <fieldset class="sm:col-span-2">
                    <legend class="text-sm font-medium text-secondary-700">Données lisibles</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                        <label v-for="r in ressources" :key="r" class="flex items-center gap-2 text-sm"><input v-model="form.ressources" type="checkbox" :value="r" class="rounded border-secondary-300 text-primary-600"> {{ noms[r] || r }}</label>
                    </div>
                    <InputError class="mt-1" :message="form.errors.ressources" />
                </fieldset>
                <div class="flex items-center justify-between gap-4 sm:col-span-2">
                    <p class="text-xs text-secondary-500">Adresse à donner au partenaire : <span class="select-all font-mono">{{ adresse }}</span></p>
                    <Bouton type="submit" :disabled="form.processing">Créer l'accès</Bouton>
                </div>
            </form>
        </Carte>
    </PageModule>
</template>
