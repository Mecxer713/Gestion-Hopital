<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Imprimer from '@/Components/Imprimer.vue';
import { peut } from '@/droits';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Bouton from '@/Components/Bouton.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import Carte from '@/Components/Carte.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, dateHeure, montant, teinte } from '@/format';

const props = defineProps({
    facture: Object,
    devise: String,
    taxes: Object,
    releve: Boolean,
    remise: Number,
    modifiable: Boolean,
    gopay_en_attente: Boolean,
    hopital: Object,
    documents: { type: Object, default: () => ({}) },
});

const estAvoir = computed(() => props.facture.type_piece === 'Avoir');
const creditable = computed(() => peut('AVOIRS:CREATE') && !estAvoir.value && ['Payée', 'Partielle'].includes(props.facture.statut) && !annulable.value);
const crediter = () => {
    const motif = prompt(`Établir un avoir qui annule toute la facture ${props.facture.num_facture}. Motif :`);
    if (motif) router.post(route('avoirs.store', props.facture.id), { motif });
};
const formRemise = useForm({ taux: Number(props.facture.remise_taux) || '', motif: props.facture.remise_motif || '' });
const remboursement = useForm({ mode: 'Espèces', reference: '' });
const payable = computed(() => ['En attente', 'Partielle'].includes(props.facture.statut));
const annulable = computed(() => peut('FACTURES:DELETE') && props.facture.statut !== 'Annulée' && !Number(props.facture.montant_paye) && !props.facture.kongo_code_dgi && !props.releve && !estAvoir.value && props.facture.statut !== 'Créditée');
const montantDevise = (valeur) => montant(valeur, props.devise);

const imprimer = () => window.print();
const annuler = () => {
    if (confirm(`Annuler la facture ${props.facture.num_facture} ? Son numéro est conservé.`)) {
        router.patch(route('factures.annuler', props.facture.id));
    }
};
const annulerPaiement = (paiement) => {
    const motif = prompt(`Motif de l'annulation du reçu ${paiement.num_recu} :`);
    if (motif) router.patch(route('paiements.annuler', paiement.id), { motif }, { preserveScroll: true });
};
const colonnesPaiements = [
    { key: 'recu_le', label: 'Date' }, { key: 'mode', label: 'Mode' }, { key: 'user', label: 'Agent' },
    { key: 'montant', label: 'Montant', droite: true }, { key: 'num_recu', label: 'Reçu' }, { key: 'actions', label: '' },
];
</script>

<template>
    <Head :title="`Facture ${facture.num_facture}`" />

    <AuthenticatedLayout>
    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <Bouton variante="neutre" :href="route('factures.index')">Retour aux factures</Bouton>
        <div class="flex flex-wrap gap-2">
            <Bouton v-if="annulable" variante="danger" @click="annuler">Annuler la facture</Bouton>
            <Bouton v-if="creditable" variante="neutre" @click="crediter">Établir un avoir</Bouton>
            <Bouton v-if="modifiable" variante="neutre" :href="route('factures.edit', facture.id)">Modifier</Bouton>
            <Bouton v-if="gopay_en_attente" variante="neutre" :href="route('factures.payment.success', facture.id)">Vérifier le paiement GoPay</Bouton>
            <Imprimer v-if="peut('FACTURES:PRINT')" genre="document" type="facture" :id="facture.id" texte="Imprimer" />
            <Bouton variante="neutre" externe :href="route('factures.pdf', facture.id)">PDF</Bouton>
            <Bouton variante="neutre" @click="imprimer">Imprimer</Bouton>
            <Bouton v-if="payable" :href="route('factures.checkout', facture.id)">Encaisser</Bouton>
        </div>
    </div>

    <p v-if="facture.avoir || facture.origine" class="no-print mx-auto mb-6 max-w-4xl rounded-2xl border border-warning-200 bg-warning-50 p-4 text-sm text-warning-800">
        <template v-if="facture.avoir">Cette facture est annulée par l'avoir <Link class="font-semibold underline" :href="route('factures.show', facture.avoir.id)">{{ facture.avoir.num_facture }}</Link>.</template>
        <template v-else>Cet avoir annule la facture <Link class="font-semibold underline" :href="route('factures.show', facture.origine.id)">{{ facture.origine.num_facture }}</Link>. Motif : {{ facture.motif_avoir }}</template>
    </p>
    <Carte v-if="facture.statut === 'À rembourser' && peut('AVOIRS:VALIDATE')" class="no-print mx-auto mb-6 max-w-4xl" :titre="`À rembourser : ${montantDevise(facture.origine.montant_paye)}`">
        <form class="flex flex-wrap items-start gap-4" @submit.prevent="remboursement.post(route('avoirs.rembourser', facture.id), { preserveScroll: true })">
            <Champ id="mode" v-model="remboursement.mode" type="select" label="Mode" :options="['Espèces', 'Virement', { value: 'GoPay', label: 'GoPay (déjà remboursé dans GoPay)' }]" />
            <Champ v-if="remboursement.mode !== 'Espèces'" id="reference" v-model="remboursement.reference" label="Référence" required :error="remboursement.errors.reference" />
            <Bouton class="mt-7" type="submit" :disabled="remboursement.processing">Enregistrer le remboursement</Bouton>
            <InputError class="w-full" :message="remboursement.errors.caisse || remboursement.errors.facture" />
        </form>
    </Carte>

    <Carte v-if="modifiable && peut('FACTURES:DISCOUNT')" class="no-print mx-auto mb-6 max-w-4xl" titre="Remise">
        <form class="flex flex-wrap items-start gap-4" @submit.prevent="formRemise.put(route('factures.remise', facture.id), { preserveScroll: true })">
            <Champ id="taux" v-model="formRemise.taux" type="number" min="0" max="100" step="0.01" label="Remise (%)" required aide="0 retire la remise." :error="formRemise.errors.taux" />
            <Champ id="motif" v-model="formRemise.motif" class="min-w-64 flex-1" label="Motif" :error="formRemise.errors.motif" />
            <Bouton class="mt-7" type="submit" variante="neutre" :disabled="formRemise.processing">Appliquer</Bouton>
        </form>
    </Carte>

    <Carte v-if="facture.paiements.length" class="no-print mx-auto mb-6 max-w-4xl" titre="Paiements">
        <TableauSimple :colonnes="colonnesPaiements" :lignes="facture.paiements">
            <template #recu_le="{ ligne }">{{ dateHeure(ligne.recu_le) }}</template>
            <template #mode="{ ligne }">{{ ligne.mode }}<span v-if="ligne.annule_le" class="ml-2 text-danger-700">Annulé : {{ ligne.motif_annulation }}</span></template>
            <template #user="{ ligne }">{{ ligne.user?.name }}</template>
            <template #montant="{ ligne }"><span :class="{ 'line-through': ligne.annule_le }">{{ montant(ligne.montant_recu, ligne.devise_recue) }}</span><span v-if="ligne.taux_change" class="block text-xs text-secondary-500">soit {{ montant(ligne.montant, ligne.devise) }}</span></template>
            <template #num_recu="{ ligne }"><a v-if="ligne.num_recu && !ligne.annule_le" class="text-primary-600 hover:underline" :href="route('paiements.recu', ligne.id)">{{ ligne.num_recu }}</a><span v-else>{{ ligne.num_recu }}</span></template>
            <template #actions="{ ligne }"><BoutonLigne v-if="peut('PAIEMENTS:DELETE') && !estAvoir && facture.statut !== 'Créditée' && !ligne.annule_le && ['Espèces', 'Virement'].includes(ligne.mode)" action="annuler" titre="Annuler ce paiement" @click="annulerPaiement(ligne)" /></template>
        </TableauSimple>
    </Carte>

    <!-- La facture en tant que telle -->
        <div class="max-w-4xl mx-auto bg-white shadow-lg print-shadow-none print-w-full print-max-w-none">

            <!-- Entête Facture -->
            <div class="p-10 border-b-4 border-primary-600 flex justify-between items-start">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-secondary-900 flex items-center gap-2">
                        <svg class="h-10 w-10 text-primary-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/>
                        </svg>
                        {{ hopital?.nom_firme }}
                    </h1>
                    <div class="mt-4 text-secondary-500 text-sm space-y-1">
                        <p class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{ [hopital?.adresse, hopital?.ville].filter(Boolean).join(', ') }}
                        </p>
                        <p class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            {{ hopital?.telephone }}
                        </p>
                    </div>
                </div>
                <div class="text-right">
                    <h2 class="text-3xl font-bold text-secondary-200 uppercase tracking-widest mb-2 flex items-center justify-end gap-2">
                        <svg class="h-8 w-8 text-secondary-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        {{ facture.type_piece }}
                    </h2>
                    <p class="text-lg font-mono text-secondary-900 font-bold">{{ facture.num_facture }}</p>
                    <p class="text-secondary-500 mt-1 flex items-center justify-end gap-1">
                        <svg class="h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        {{ date(facture.date_facture) }}
                    </p>
                </div>
            </div>

            <!-- Infos Patient & Facture -->
            <div class="p-10 grid grid-cols-2 gap-10">
                <div>
                    <h3 class="text-xs font-bold text-secondary-400 uppercase tracking-widest mb-2 flex items-center gap-1">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Facturé à
                    </h3>
                    <p class="text-lg font-bold text-secondary-900">{{ facture.nom_patient }}</p>
                    <p class="text-secondary-500 text-sm mt-1">{{ facture.patient ? `Dossier ${facture.patient.num_dossier}` : '' }}</p>
                </div>
                <div class="text-right">
                    <h3 class="text-xs font-bold text-secondary-400 uppercase tracking-widest mb-2">Détails de Paiement</h3>
                    <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold" :class="teinte(facture.statut)">
                        Statut : {{ facture.statut }}
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto px-10 pb-10">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b-2 border-secondary-200 text-xs uppercase tracking-wider text-secondary-500">
                            <th class="py-3">Désignation</th><th class="py-3 text-right">Qté</th><th class="py-3 text-right">Prix unitaire</th><th class="py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="text-secondary-900">
                        <tr v-for="ligne in facture.lignes" :key="ligne.id" class="border-b border-secondary-100">
                            <td class="py-3">{{ ligne.libelle }}</td>
                            <td class="py-3 text-right tabular-nums">{{ Number(ligne.quantite) }}</td>
                            <td class="py-3 text-right tabular-nums">{{ montant(ligne.prix_brut ?? ligne.prix_unitaire) }}</td>
                            <td class="py-3 text-right tabular-nums">{{ montantDevise(ligne.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <dl class="ml-auto max-w-md space-y-2 bg-secondary-50 p-8 text-secondary-600 print-bg-white">
                <div v-if="remise" class="flex justify-between"><dt>Remise ({{ Number(facture.remise_taux) }} %, déjà déduite)</dt><dd class="tabular-nums">{{ montantDevise(-remise) }}</dd></div>
                <template v-if="taxes.montant_taxe">
                    <div class="flex justify-between"><dt>Sous-total (HT)</dt><dd class="tabular-nums">{{ montantDevise(taxes.montant_ht) }}</dd></div>
                    <div v-for="t in taxes.detail" :key="`${t.groupe}-${t.taux}`" class="flex justify-between"><dt>{{ taxes.taxe_nom }} ({{ t.taux }} %){{ taxes.detail.length > 1 ? `, groupe ${t.groupe}` : '' }}</dt><dd class="tabular-nums">{{ montantDevise(t.taxe) }}</dd></div>
                </template>
                <div class="flex justify-between text-lg font-bold text-secondary-900"><dt>Total</dt><dd class="tabular-nums">{{ montantDevise(facture.montant_total) }}</dd></div>
                <div v-for="p in facture.payeurs" :key="p.id" class="flex justify-between"><dt>{{ p.entreprise?.nom_entrep }}{{ p.taux === null ? '' : ` (${p.taux} %)` }}</dt><dd class="tabular-nums">{{ montantDevise(-p.montant) }}</dd></div>
                <div v-if="!estAvoir" class="flex justify-between"><dt>Déjà payé</dt><dd class="tabular-nums">{{ montantDevise(facture.montant_paye) }}</dd></div>
                <div v-if="!estAvoir && !['Annulée', 'Créditée'].includes(facture.statut)" class="flex justify-between border-t border-secondary-200 pt-2 text-lg font-bold text-primary-700"><dt>{{ facture.solde < 0 ? 'Trop-perçu' : 'Reste à payer' }}</dt><dd class="tabular-nums">{{ montantDevise(Math.abs(facture.solde)) }}</dd></div>
            </dl>

            <!-- Bloc KongoFiscal (Affiché uniquement si kongo_code_dgi existe) -->
            <div v-if="facture.kongo_code_dgi" class="px-10 pb-10">
                <div class="flex justify-between items-end mb-1 text-xs font-bold text-secondary-700 uppercase tracking-widest">
                    <span>--- ELÉMENTS DE SÉCURITÉ DE LA FACTURE NORMALISÉE ---</span>
                    <span>ISF: {{ facture.kongo_isf }}</span>
                </div>
                <div class="border-4 border-secondary-200 p-6 flex justify-between items-center bg-white">
                    <div class="w-1/3">
                        <!-- QR Code rendu (si c'est une image base64, sinon on pourrait utiliser un composant QR) -->
                        <img v-if="facture.kongo_qr_code" :src="facture.kongo_qr_code.startsWith('data:') ? facture.kongo_qr_code : 'data:image/png;base64,' + facture.kongo_qr_code" alt="QR Code" class="w-40 h-40 object-contain border border-secondary-100" />
                    </div>
                    <div class="w-2/3 text-right space-y-2">
                        <div class="mb-4">
                            <p class="text-sm font-semibold text-secondary-800">Code DEF/DGI</p>
                            <p class="text-lg font-bold font-mono text-secondary-900 tracking-tight">{{ facture.kongo_code_dgi }}</p>
                        </div>
                        <div class="flex justify-end gap-16 text-sm font-medium">
                            <span class="text-secondary-600">DEF NID:</span>
                            <span class="font-bold text-secondary-900">{{ facture.kongo_nid }}</span>
                        </div>
                        <div class="flex justify-end gap-16 text-sm font-medium">
                            <span class="text-secondary-600">DEF Compteurs:</span>
                            <span class="font-bold text-secondary-900">{{ facture.kongo_compteurs }}</span>
                        </div>
                        <div class="flex justify-end gap-16 text-sm font-medium">
                            <span class="text-secondary-600">DEF Heure:</span>
                            <span class="font-bold text-secondary-900">{{ facture.kongo_heure }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mentions Légales et Footer -->
            <div class="p-10 text-center text-secondary-500 text-sm border-t border-secondary-100 print-border-none space-y-4">
                <p v-if="documents?.thank_you_message" class="font-medium text-secondary-700">{{ documents.thank_you_message }}</p>
                <p v-else>Merci pour votre confiance.</p>

                <div v-if="documents?.bank_info" class="text-xs">
                    <span class="font-bold">Informations bancaires : </span>{{ documents.bank_info }}
                </div>
                
                <div v-if="documents?.legal_mentions" class="text-xs text-secondary-400">
                    {{ documents.legal_mentions }}
                </div>
                
                <p v-if="documents?.footer_text" class="mt-4 text-xs">{{ documents.footer_text }}</p>
                <p v-else class="mt-1">Cette facture est générée informatiquement et est valide sans signature.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
    /* Styles d'impression */
    @media print {
        .no-print, aside, body header {
            display: none !important;
        }
        body {
            background-color: white !important;
        }
        body .min-h-screen {
            margin-left: 0 !important;
        }
        .print-bg-white {
            background-color: white !important;
        }
        .print-p-0 {
            padding: 0 !important;
        }
        .print-shadow-none {
            box-shadow: none !important;
        }
        .print-w-full {
            width: 100% !important;
        }
        .print-max-w-none {
            max-width: none !important;
        }
        .print-border-none {
            border: none !important;
        }
    }
</style>
