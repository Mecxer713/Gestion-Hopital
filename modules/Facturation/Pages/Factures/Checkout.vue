<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Banknote, Landmark, Wallet } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import { montant } from '@/format';

const props = defineProps({ facture: Object, default_telephone: String, devise: String, equivalents: Object, caisse_ouverte: Boolean });

const modes = [
    { valeur: 'cash', titre: 'Espèces', aide: 'Paiement au guichet', icone: Banknote },
    { valeur: 'gopay', titre: 'GoPay', aide: 'Mobile Money et cartes', icone: Wallet },
    { valeur: 'transfer', titre: 'Virement', aide: 'Avec sa référence bancaire', icone: Landmark },
];
const form = useForm({ payment_method: 'cash', montant: props.facture.solde, devise_recue: props.devise, telephone: props.default_telephone, reference: '' });
const enDevise = computed(() => form.payment_method !== 'gopay' && form.devise_recue !== props.devise);
const du = computed(() => (form.payment_method === 'gopay' ? props.facture.solde : props.equivalents[form.devise_recue].montant));
watch(() => [form.devise_recue, form.payment_method], () => (form.montant = du.value));
</script>

<template>
    <PageModule :titre="`Encaisser ${facture.num_facture}`" :sous-titre="facture.nom_patient" :retour="route('factures.show', facture.id)" largeur="max-w-3xl">
        <Carte>
            <dl class="grid gap-4 sm:grid-cols-3">
                <div><dt class="text-xs text-secondary-500">À charge du patient</dt><dd class="font-semibold text-secondary-900">{{ montant(facture.part_patient, devise) }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Déjà payé</dt><dd class="font-semibold text-secondary-900">{{ montant(facture.montant_paye, devise) }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Reste à payer</dt><dd class="text-xl font-bold text-primary-700">{{ montant(facture.solde, devise) }}</dd></div>
            </dl>
        </Carte>

        <form class="space-y-6" @submit.prevent="form.post(route('factures.checkout.process', facture.id))">
            <Carte titre="Paiement">
                <fieldset class="mb-5 grid gap-3 sm:grid-cols-3">
                    <legend class="sr-only">Mode de paiement</legend>
                    <label v-for="m in modes" :key="m.valeur" class="flex cursor-pointer flex-col items-center rounded-xl border-2 p-4 text-center focus-within:ring-2 focus-within:ring-primary-500" :class="form.payment_method === m.valeur ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-secondary-200 text-secondary-600 hover:bg-secondary-50'">
                        <input v-model="form.payment_method" type="radio" :value="m.valeur" class="sr-only">
                        <component :is="m.icone" class="mb-2 h-7 w-7" />
                        <span class="font-semibold">{{ m.titre }}</span>
                        <span class="text-xs">{{ m.aide }}</span>
                    </label>
                </fieldset>
                <p v-if="form.payment_method === 'cash' && !caisse_ouverte" class="mb-5 rounded-xl border border-warning-200 bg-warning-50 p-3 text-sm text-warning-700">
                    Votre caisse n'est pas ouverte. <Link :href="route('caisse.index')" class="font-semibold underline">Ouvrir la caisse</Link>
                </p>
                <InputError class="mb-4" :message="form.errors.caisse" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <Champ v-if="form.payment_method !== 'gopay' && Object.keys(equivalents).length > 1" id="devise_recue" v-model="form.devise_recue" type="select" label="Devise reçue" :options="Object.keys(equivalents)" :aide="enDevise ? `Taux : 1 ${devise} = ${Number(equivalents[form.devise_recue].taux.toFixed(4))} ${form.devise_recue}. Reste à payer : ${montant(du, form.devise_recue)}` : undefined" :error="form.errors.devise_recue" />
                    <Champ id="montant" v-model="form.montant" type="number" min="0.01" step="0.01" :max="du" :label="`Montant reçu (${enDevise ? form.devise_recue : devise})`" required aide="Un acompte est possible : le solde reste dû." :error="form.errors.montant" />
                    <Champ v-if="form.payment_method === 'gopay'" id="telephone" v-model="form.telephone" type="tel" label="Téléphone Mobile Money" required :error="form.errors.telephone" />
                    <Champ v-if="form.payment_method === 'transfer'" id="reference" v-model="form.reference" label="Référence du virement" required :error="form.errors.reference" />
                </div>
            </Carte>
            <div class="flex justify-end gap-3">
                <Bouton variante="neutre" :href="route('factures.show', facture.id)">Plus tard</Bouton>
                <Bouton type="submit" :disabled="form.processing || (form.payment_method === 'cash' && !caisse_ouverte)">Enregistrer le paiement</Bouton>
            </div>
        </form>
    </PageModule>
</template>
