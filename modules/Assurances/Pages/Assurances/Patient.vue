<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { date, dateHeure, montant } from '@/format';

const props = defineProps({ patient: Object, couvertures: Array, appliques: Array, accords: Array, payeurs: Array, devises: Array, devise: String });
const verifier = (c, statut) => {
    const reference = prompt(`${statut} chez ${c.payeur}. Référence ou nom de la personne jointe (facultatif) :`);
    if (reference !== null) router.post(route('couvertures.verifier', c.id), { statut, reference }, { preserveScroll: true });
};
const demande = useForm({ entreprise_id: props.appliques[0]?.entreprise_id ?? props.payeurs[0]?.value ?? null, objet: '', montant_demande: '', devise: props.devise });
const reponse = useForm({ statut: 'Accordé', montant_accorde: '', reference: '', expire_le: '', reponse: '' });
const enCours = ref(null);
const supprimer = (a) => confirm('Supprimer cette demande ?') && router.delete(route('prises-en-charge.destroy', a.id), { preserveScroll: true });
</script>

<template>
    <PageModule :titre="`Assurances de ${patient.nom_pat}`" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-5xl">
        <template #actions><Bouton variante="neutre" :href="route('couvertures.index', patient.id)">Modifier les couvertures</Bouton></template>
        <Carte titre="Droits">
            <p class="mb-4 text-sm text-secondary-700">Prochaine facture : <template v-if="appliques.length">{{ appliques.map((p) => `${p.nom} ${p.taux} %`).join(', ') }}.</template><template v-else>le patient paie la totalité.</template></p>
            <TableauSimple :colonnes="[{ key: 'payeur', label: 'Payeur' }, { key: 'num_affilie', label: 'N° d\'affilié' }, { key: 'fin', label: 'Fin' }, { key: 'verification', label: 'Dernière vérification' }, { key: 'actions', label: '', droite: true }]" :lignes="couvertures" vide="Aucune couverture enregistrée.">
                <template #payeur="{ ligne }">{{ ligne.payeur }}<span class="block text-xs text-secondary-500">{{ ligne.telephone }}</span></template>
                <template #fin="{ ligne }"><span :class="ligne.perimee ? 'font-semibold text-danger-700' : ''">{{ ligne.fin ? date(ligne.fin) : 'sans limite' }}</span></template>
                <template #verification="{ ligne }"><template v-if="ligne.verification"><span :class="ligne.verification.statut === 'Droits fermés' ? 'font-semibold text-danger-700' : 'text-emerald-700'">{{ ligne.verification.statut }}</span><span class="block text-xs text-secondary-500">{{ dateHeure(ligne.verification.created_at) }}, {{ ligne.verification.user?.name }} {{ ligne.verification.reference }}</span></template><span v-else class="text-warning-700">Jamais vérifiés</span></template>
                <template #actions="{ ligne }"><span v-if="peutRoute('couvertures.verifier')" class="inline-flex gap-2"><Bouton variante="neutre" @click="verifier(ligne, 'Droits ouverts')">Ouverts</Bouton><Bouton variante="neutre" @click="verifier(ligne, 'Droits fermés')">Fermés</Bouton></span></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Accords préalables">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Demandé' }, { key: 'payeur', label: 'Payeur' }, { key: 'objet', label: 'Objet' }, { key: 'montant', label: 'Montant', droite: true }, { key: 'statut', label: 'Réponse' }, { key: 'actions', label: '', droite: true }]" :lignes="accords" vide="Aucune demande.">
                <template #created_at="{ ligne }">{{ date(ligne.created_at) }}</template>
                <template #payeur="{ ligne }">{{ ligne.entreprise?.nom_entrep }}</template>
                <template #montant="{ ligne }">{{ ligne.montant_accorde ?? ligne.montant_demande ? montant(ligne.montant_accorde ?? ligne.montant_demande, ligne.devise) : '' }}</template>
                <template #statut="{ ligne }">{{ ligne.statut }}<template v-if="ligne.reference">, n° {{ ligne.reference }}</template><span v-if="ligne.expire_le || ligne.reponse" class="block text-xs text-secondary-500">{{ ligne.expire_le ? `valable jusqu'au ${date(ligne.expire_le)}` : '' }} {{ ligne.reponse }}</span></template>
                <template #actions="{ ligne }"><span v-if="ligne.statut === 'Demandé'" class="inline-flex gap-2"><Bouton v-if="peutRoute('prises-en-charge.repondre')" variante="neutre" @click="enCours = ligne">Répondre</Bouton><Bouton v-if="peutRoute('prises-en-charge.destroy')" variante="neutre" @click="supprimer(ligne)">Supprimer</Bouton></span></template>
            </TableauSimple>
            <form v-if="enCours" class="mt-5 grid items-start gap-4 rounded-xl bg-secondary-50 p-4 sm:grid-cols-4" @submit.prevent="reponse.patch(route('prises-en-charge.repondre', enCours.id), { preserveScroll: true, onSuccess: () => { enCours = null; reponse.reset(); } })">
                <p class="text-sm font-medium sm:col-span-4">Réponse de {{ enCours.entreprise?.nom_entrep }} : {{ enCours.objet }}</p>
                <Champ id="statut" v-model="reponse.statut" type="select" label="Réponse" :options="['Accordé', 'Refusé']" />
                <Champ id="reference" v-model="reponse.reference" label="N° d'accord" :error="reponse.errors.reference" />
                <Champ id="montant_accorde" v-model="reponse.montant_accorde" type="number" min="0" step="0.01" :label="`Montant accordé (${enCours.devise})`" :error="reponse.errors.montant_accorde" />
                <Champ id="expire_le" v-model="reponse.expire_le" type="date" label="Valable jusqu'au" :error="reponse.errors.expire_le" />
                <Champ id="reponse" v-model="reponse.reponse" class="sm:col-span-4" label="Précision" :error="reponse.errors.reponse" />
                <div class="flex justify-end gap-3 sm:col-span-4"><Bouton variante="neutre" @click="enCours = null">Annuler</Bouton><Bouton type="submit" :disabled="reponse.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte v-if="payeurs.length && peutRoute('prises-en-charge.store')" titre="Demander un accord">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="demande.post(route('prises-en-charge.store', patient.id), { preserveScroll: true, onSuccess: () => demande.reset() })">
                <Champ id="entreprise_id" v-model="demande.entreprise_id" type="select" label="Payeur" :options="payeurs" :error="demande.errors.entreprise_id" />
                <Champ id="objet" v-model="demande.objet" class="sm:col-span-3" label="Soin ou intervention" required :error="demande.errors.objet" />
                <Champ id="montant_demande" v-model="demande.montant_demande" type="number" min="0" step="0.01" label="Montant estimé" :error="demande.errors.montant_demande" />
                <Champ id="devise" v-model="demande.devise" type="select" label="Devise" :options="devises" />
                <Bouton class="mt-7" type="submit" :disabled="demande.processing">Enregistrer</Bouton>
            </form>
        </Carte>
    </PageModule>
</template>
