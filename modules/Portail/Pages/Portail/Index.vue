<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure } from '@/format';

const props = defineProps({ patient: Object, documents: Array, liens: Array, accord: Boolean, sms: Boolean, jours: Number });
const form = useForm({ document: '', sms: props.sms });
const couper = (l) => {
    if (confirm('Couper ce lien ? Le patient ne pourra plus l\'ouvrir.')) router.delete(route('liens.destroy', l.id), { preserveScroll: true });
};
</script>

<template>
    <PageModule titre="Envoyer un document au patient" :sous-titre="`${patient.nom_pat}, dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-4xl">
        <div v-if="$page.props.flash?.identifiants?.lien" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">
            <p class="font-bold">Lien du patient, affiché une seule fois</p>
            <p class="mt-2 select-all break-all font-mono">{{ $page.props.flash.identifiants.lien }}</p>
        </div>
        <p v-if="!accord" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">L'accord du patient pour l'accès par un lien n'est pas noté. <Link class="font-semibold underline" :href="route('confidentialite.show', patient.id)">Le noter</Link></p>
        <Carte v-else titre="Nouveau lien" :aide="`Il marche ${jours} jours. Le patient confirme sa date de naissance, ou son numéro de dossier si elle est inconnue.`">
            <form class="space-y-5" @submit.prevent="form.post(route('liens.store', patient.id), { preserveScroll: true, onSuccess: () => form.reset() })">
                <Champ id="document" v-model="form.document" type="select" label="Document" required :options="[{ value: '', label: documents.length ? 'Choisir' : 'Aucun document prêt' }, ...documents]" :error="form.errors.document" />
                <label class="flex items-center gap-2 text-sm" :class="{ 'text-secondary-400': !sms }"><input v-model="form.sms" type="checkbox" :disabled="!sms" class="rounded border-secondary-300 text-primary-600"> Envoyer par SMS au {{ patient.tel_pat }}<template v-if="!sms"> (indisponible)</template></label>
                <InputError :message="form.errors.sms" />
                <div class="flex justify-end"><Bouton type="submit" :disabled="form.processing">Créer le lien</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Liens créés">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Créé le' }, { key: 'titre', label: 'Document' }, { key: 'envoi', label: 'Envoi' }, { key: 'ouvert_le', label: 'Ouvert le' }, { key: 'etat', label: 'État' }, { key: 'actions', label: '', droite: true }]" :lignes="liens" vide="Aucun lien.">
                <template #created_at="{ ligne }">{{ dateHeure(ligne.created_at) }}</template>
                <template #ouvert_le="{ ligne }">{{ dateHeure(ligne.ouvert_le) }}</template>
                <template #actions="{ ligne }"><BoutonLigne v-if="['Actif', 'Ouvert'].includes(ligne.etat)" action="annuler" titre="Couper le lien" @click="couper(ligne)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
