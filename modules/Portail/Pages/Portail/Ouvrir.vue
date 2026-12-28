<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Bouton from '@/Components/Bouton.vue';
import Champ from '@/Components/Champ.vue';
import { date, montant } from '@/format';

const props = defineProps({ invalide: Boolean, jeton: String, hopital: Object, naissance: Boolean, document: Object, expire_le: String });
const form = useForm({ reponse: '' });
const paiement = useForm({ telephone: props.document?.payer?.telephone || '' });
</script>

<template>
    <Head title="Votre document" />
    <main class="flex min-h-screen flex-col items-center bg-secondary-50 px-4 py-10">
        <div class="w-full max-w-md rounded-3xl bg-white p-7 shadow-sm ring-1 ring-secondary-200">
            <template v-if="invalide">
                <h1 class="text-xl font-bold text-secondary-900">Ce lien ne fonctionne pas</h1>
                <p class="mt-3 text-sm text-secondary-600">Il a peut-être expiré. Demandez un nouveau lien à votre hôpital.</p>
            </template>
            <template v-else>
                <p class="text-sm font-semibold text-primary-700">{{ hopital.nom }}</p>
                <form v-if="!document" class="mt-3 space-y-5" @submit.prevent="form.post(route('portail.verifier', jeton))">
                    <h1 class="text-xl font-bold text-secondary-900">Un document vous attend</h1>
                    <Champ id="reponse" v-model="form.reponse" :type="naissance ? 'date' : 'text'" :label="naissance ? 'Votre date de naissance' : 'Votre numéro de dossier'" :aide="naissance ? 'Pour vérifier que c\'est bien vous.' : 'Il est écrit sur vos papiers de l\'hôpital, par exemple P-2026-00012.'" required autocomplete="off" :error="form.errors.reponse" />
                    <Bouton type="submit" class="w-full" :disabled="form.processing">Ouvrir</Bouton>
                </form>
                <template v-else>
                    <h1 class="mt-3 text-xl font-bold text-secondary-900">{{ document.titre }}</h1>
                    <dl class="mt-4 divide-y divide-secondary-100 text-sm"><div v-for="(valeur, nom) in document.lignes" :key="nom" class="flex justify-between gap-4 py-2"><dt class="text-secondary-500">{{ nom }}</dt><dd class="text-right font-medium">{{ valeur }}</dd></div></dl>
                    <Bouton externe class="mt-6 w-full" :variante="document.payer ? 'neutre' : 'primaire'" :href="route('portail.pdf', jeton)">Télécharger le document (PDF)</Bouton>
                    <form v-if="document.payer" class="mt-6 space-y-4 border-t border-secondary-100 pt-6" @submit.prevent="paiement.post(route('portail.payer', jeton))">
                        <Champ id="telephone" v-model="paiement.telephone" type="tel" label="Numéro de paiement mobile" required :error="paiement.errors.telephone" />
                        <Bouton type="submit" class="w-full" :disabled="paiement.processing">Payer {{ montant(document.payer.montant, document.payer.devise) }}</Bouton>
                    </form>
                    <p class="mt-6 text-xs text-secondary-500">Ce lien marche jusqu'au {{ date(expire_le) }}. Ne le transmettez à personne.</p>
                </template>
                <p v-if="hopital.telephone" class="mt-4 text-xs text-secondary-500">Une question ? Appelez le {{ hopital.telephone }}.</p>
            </template>
            <ApplicationLogo class="mx-auto mt-8 h-8 w-auto" />
        </div>
    </main>
</template>
