<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure, montant } from '@/format';

const props = defineProps({ devises: Array, session: Object, historique: Object, responsable: Boolean, taux: Array });
const change = useForm({ de: 'USD', vers: 'CDF', taux: '' });

const parDevise = () => Object.fromEntries(props.devises.map((d) => [d, '']));
const ouverture = useForm({ fonds: parDevise() });
const cloture = useForm({ compte: parDevise(), note: '' });

const fermer = () => {
    if (confirm('Clôturer la caisse ? Le comptage ne pourra plus être modifié.')) {
        cloture.post(route('caisse.fermer'), { onSuccess: () => cloture.reset() });
    }
};
const liste = (montants) => Object.entries(montants || {}).map(([d, m]) => montant(m, d)).join(' · ') || '0';
const avecEcart = (s) => Object.values(s.ecart || {}).some(Number);
const colonnes = [
    ...(props.responsable ? [{ key: 'user', label: 'Agent' }] : []),
    { key: 'ouverte_le', label: 'Ouverture' }, { key: 'fermee_le', label: 'Clôture' }, { key: 'fonds', label: 'Fonds' },
    { key: 'attendu', label: 'Attendu' }, { key: 'compte', label: 'Compté' }, { key: 'ecart', label: 'Écart' },
];
</script>

<template>
    <PageModule titre="Caisse" sous-titre="Chaque agent ouvre et clôture sa propre caisse.">
        <Carte v-if="!session" titre="Ouvrir ma caisse" aide="Indiquez les espèces présentes au départ. Laissez vide si la caisse est vide.">
            <form @submit.prevent="ouverture.post(route('caisse.ouvrir'), { onSuccess: () => ouverture.reset() })">
                <div class="grid gap-4 sm:grid-cols-3">
                    <Champ v-for="d in devises" :id="`fonds-${d}`" :key="d" v-model="ouverture.fonds[d]" type="number" min="0" step="0.01" :label="`Fonds de départ (${d})`" :error="ouverture.errors[`fonds.${d}`]" />
                </div>
                <Bouton class="mt-5" type="submit" :disabled="ouverture.processing">Ouvrir la caisse</Bouton>
            </form>
        </Carte>
        <Carte v-else titre="Ma caisse est ouverte" :aide="`Depuis le ${dateHeure(session.ouverte_le)}, avec ${session.encaissements} encaissement(s) en espèces.`">
            <form @submit.prevent="fermer">
                <p class="mb-4 text-sm text-secondary-600">Fonds de départ : {{ liste(session.fonds) }}. Pour clôturer, comptez toutes les espèces présentes, fonds de départ compris.</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <Champ v-for="d in devises" :id="`compte-${d}`" :key="d" v-model="cloture.compte[d]" type="number" min="0" step="0.01" :required="session.devises.includes(d)" :label="`Espèces comptées (${d})`" :error="cloture.errors[`compte.${d}`]" />
                    <Champ id="note" v-model="cloture.note" class="sm:col-span-3" type="textarea" label="Remarque" aide="Obligatoire s'il y a un écart." :error="cloture.errors.note || cloture.errors.compte" />
                </div>
                <Bouton class="mt-5" type="submit" :disabled="cloture.processing">Clôturer la caisse</Bouton>
            </form>
        </Carte>

        <Carte v-if="responsable && devises.length > 1" titre="Taux de change" aide="Il sert quand un patient paie dans une autre devise que celle de la facture. Chaque paiement garde le taux du jour.">
            <p v-if="!taux.length" class="mb-4 text-sm text-secondary-500">Aucun taux enregistré : les paiements se font dans la devise de la facture.</p>
            <ul v-else class="mb-4 space-y-1 text-sm text-secondary-800">
                <li v-for="t in taux" :key="t.id"><strong>1 {{ t.de }} = {{ t.taux }} {{ t.vers }}</strong> <span class="text-secondary-500">depuis le {{ dateHeure(t.created_at) }}</span></li>
            </ul>
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="change.post(route('caisse.taux'), { preserveScroll: true, onSuccess: () => change.reset('taux') })">
                <Champ id="change-de" v-model="change.de" type="select" label="1" :options="devises" :error="change.errors.de" />
                <Champ id="change-taux" v-model="change.taux" type="number" min="0.0001" step="0.0001" label="vaut" required :error="change.errors.taux" />
                <Champ id="change-vers" v-model="change.vers" type="select" label="en" :options="devises" :error="change.errors.vers" />
                <Bouton class="mt-7" type="submit" :disabled="change.processing">Enregistrer le taux</Bouton>
            </form>
        </Carte>

        <Carte :titre="responsable ? 'Toutes les caisses' : 'Mes caisses'">
            <TableauSimple :colonnes="colonnes" :lignes="historique.data" vide="Aucune caisse ouverte pour le moment.">
                <template #user="{ ligne }">{{ ligne.user?.name }}</template>
                <template #ouverte_le="{ ligne }">{{ dateHeure(ligne.ouverte_le) }}</template>
                <template #fermee_le="{ ligne }">{{ ligne.fermee_le ? dateHeure(ligne.fermee_le) : 'En cours' }}</template>
                <template #fonds="{ ligne }">{{ liste(ligne.fonds) }}</template>
                <template #attendu="{ ligne }">{{ ligne.fermee_le ? liste(ligne.attendu) : '' }}</template>
                <template #compte="{ ligne }">{{ ligne.fermee_le ? liste(ligne.compte) : '' }}</template>
                <template #ecart="{ ligne }">
                    <template v-if="ligne.fermee_le">
                        <span v-if="avecEcart(ligne)" class="font-semibold text-danger-700">{{ liste(ligne.ecart) }}</span><span v-else>Aucun</span>
                        <p v-if="ligne.note" class="text-xs text-secondary-500">{{ ligne.note }}</p>
                    </template>
                </template>
            </TableauSimple>
            <Pagination :page="historique" />
        </Carte>
    </PageModule>
</template>
