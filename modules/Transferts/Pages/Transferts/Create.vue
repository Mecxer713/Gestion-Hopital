<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ patient: Object, accord: Boolean, hopitaux: Array, rubriques: Object, bases: Array });
const form = useForm({ destination_id: '', service: '', motif: '', urgent: false, base_accord: props.bases[0], rubriques: Object.keys(props.rubriques) });
</script>

<template>
    <PageModule titre="Transférer vers un autre hôpital" :sous-titre="`${patient.nom_pat}, dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-3xl">
        <p v-if="accord === false" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm text-danger-800">Ce patient a refusé le partage de son dossier. L'envoi n'est pas possible.</p>
        <p v-else-if="accord !== true" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">L'accord du patient n'est pas noté. <Link class="font-semibold underline" :href="route('confidentialite.show', patient.id)">Le noter</Link>, ou choisir « Urgence vitale » si sa vie est en danger et qu'il ne peut pas répondre.</p>
        <Carte v-if="accord !== false">
            <form class="grid items-start gap-5 sm:grid-cols-2" @submit.prevent="form.post(route('transferts.store', patient.id))">
                <Champ id="destination" v-model="form.destination_id" type="select" label="Hôpital de destination" required :options="[{ value: '', label: 'Choisir' }, ...hopitaux.map((h) => ({ value: h.id, label: [h.nom_firme, h.adresse].filter(Boolean).join(', ') }))]" :error="form.errors.destination_id" />
                <Champ id="service" v-model="form.service" label="Service demandé" :error="form.errors.service" />
                <Champ id="motif" v-model="form.motif" type="textarea" class="sm:col-span-2" label="Motif et état du patient" required :error="form.errors.motif || form.errors.patient_id" />
                <Champ v-if="accord !== true" id="base" v-model="form.base_accord" type="select" label="Base de l'envoi" :options="bases" :error="form.errors.base_accord" />
                <label class="flex items-center gap-2 self-center text-sm"><input v-model="form.urgent" type="checkbox" class="rounded border-secondary-300 text-primary-600"> Transfert urgent</label>
                <fieldset class="sm:col-span-2">
                    <legend class="text-sm font-medium text-secondary-700">Parties du dossier à joindre</legend>
                    <p class="mt-1 text-xs text-secondary-500">L'identité, le groupe sanguin, les allergies et les antécédents partent toujours.</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2"><label v-for="(titre, cle) in rubriques" :key="cle" class="flex items-center gap-2 text-sm"><input v-model="form.rubriques" type="checkbox" :value="cle" class="rounded border-secondary-300 text-primary-600"> {{ titre }}</label></div>
                    <InputError class="mt-1" :message="form.errors.rubriques" />
                </fieldset>
                <div class="flex justify-end sm:col-span-2"><Bouton type="submit" :disabled="form.processing">Envoyer le dossier</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
