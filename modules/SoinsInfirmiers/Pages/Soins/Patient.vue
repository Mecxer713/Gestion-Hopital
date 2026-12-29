<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import NoterSoin from '@modules/SoinsInfirmiers/Components/NoterSoin.vue';
import { peutRoute } from '@/droits';
import { dateHeure } from '@/format';

const props = defineProps({ patient: Object, soins: Array, constantes: Array, mesures: Object, types: Array, prescriptions: Array });
const maintenant = new Date();
maintenant.setMinutes(0, 0, 0);
const form = useForm({ type: 'Médicament', libelle: '', consigne: '', debut: `${maintenant.toLocaleDateString('sv-SE')}T${String(maintenant.getHours()).padStart(2, '0')}:00`, toutes_les: '', nombre: 1, ordonnance_ligne_id: null });
const prescrire = () => {
    const p = props.prescriptions.find((x) => x.id === form.ordonnance_ligne_id);
    if (p) Object.assign(form, { type: 'Médicament', libelle: p.libelle, consigne: p.consigne });
};
const releve = useForm({ mesures: Object.fromEntries(Object.keys(props.mesures).map((c) => [c, null])), note: '' });
const retirer = (s) => {
    const suite = props.soins.some((x) => x.serie === s.serie && x.id !== s.id && x.statut === 'À faire' && x.prevu_le > s.prevu_le)
        && confirm('Retirer aussi toute la suite de cette série ? « Annuler » ne retire que ce soin.');
    if (suite || confirm(`Retirer « ${s.libelle} » du plan ?`)) router.delete(route('soins.destroy', s.id), { data: { suite }, preserveScroll: true });
};
// Seules les mesures déjà prises ont une colonne.
const colonnesConstantes = computed(() => [{ key: 'pris_le', label: 'Date' }, ...Object.entries(props.mesures).filter(([c]) => props.constantes.some((r) => r.mesures[c] !== undefined)).map(([c, [nom, unite]]) => ({ key: c, label: `${nom} (${unite})`, droite: true })), { key: 'note', label: 'Note' }, { key: 'par', label: 'Par' }]);
const lignesConstantes = computed(() => props.constantes.map((r) => ({ id: r.id, pris_le: dateHeure(r.pris_le), ...r.mesures, note: r.note, par: r.user?.name })));
</script>

<template>
    <PageModule :titre="`Soins de ${patient.nom_pat}`" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('soins.index')">
        <template #actions><Bouton variante="neutre" :href="route('patients.show', patient.id)">Dossier du patient</Bouton></template>
        <p v-if="patient.allergies" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm font-semibold text-danger-800">Allergies : {{ patient.allergies }}</p>
        <Carte titre="Plan de soins">
            <TableauSimple :colonnes="[{ key: 'prevu_le', label: 'Prévu' }, { key: 'libelle', label: 'Soin' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }]" :lignes="soins" vide="Aucun soin planifié.">
                <template #prevu_le="{ ligne }">{{ dateHeure(ligne.prevu_le) }}</template>
                <template #libelle="{ ligne }"><span class="font-medium">{{ ligne.libelle }}</span> <span class="text-secondary-500">{{ ligne.type }}</span><span v-if="ligne.consigne" class="block text-xs text-secondary-600">{{ ligne.consigne }}</span></template>
                <template #statut="{ ligne }">{{ ligne.statut }}<template v-if="ligne.fait_le"> le {{ dateHeure(ligne.fait_le) }}, {{ ligne.fait_par?.name }}</template><span v-if="ligne.commentaire" class="block text-xs">{{ ligne.commentaire }}</span></template>
                <template #actions="{ ligne }"><template v-if="ligne.statut === 'À faire'"><NoterSoin :soin="ligne" /><BoutonLigne v-if="peutRoute('soins.destroy')" action="supprimer" titre="Retirer" @click="retirer(ligne)" /></template></template>
            </TableauSimple>
        </Carte>
        <Carte v-if="peutRoute('soins.store')" titre="Planifier un soin">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="form.post(route('soins.store', patient.id), { preserveScroll: true, onSuccess: () => form.reset() })">
                <Champ v-if="prescriptions.length" id="ordonnance_ligne_id" v-model="form.ordonnance_ligne_id" class="sm:col-span-4" type="select" label="D'après une prescription validée" :options="[{ value: null, label: 'Aucune' }, ...prescriptions.map((p) => ({ value: p.id, label: `${p.libelle}, ${p.consigne} (${p.ordonnance})` }))]" :error="form.errors.ordonnance_ligne_id" @change="prescrire" />
                <Champ id="type" v-model="form.type" type="select" label="Type" :options="types" :error="form.errors.type" />
                <Champ id="libelle" v-model="form.libelle" class="sm:col-span-3" label="Soin" required :error="form.errors.libelle" />
                <Champ id="debut" v-model="form.debut" type="datetime-local" label="Première heure" required :error="form.errors.debut" />
                <Champ id="toutes_les" v-model="form.toutes_les" type="number" min="1" max="168" label="Puis toutes les (heures)" :error="form.errors.toutes_les" />
                <Champ id="nombre" v-model="form.nombre" type="number" min="1" max="60" label="Nombre de fois" required :error="form.errors.nombre" />
                <Champ id="consigne" v-model="form.consigne" class="sm:col-span-4" label="Consigne" :error="form.errors.consigne" />
                <div class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="form.processing">Ajouter au plan</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Constantes">
            <form v-if="peutRoute('constantes.store')" class="mb-6 grid items-start gap-4 sm:grid-cols-5" @submit.prevent="releve.post(route('constantes.store', patient.id), { preserveScroll: true, onSuccess: () => releve.reset() })">
                <Champ v-for="([nom, unite, min, max], cle) in mesures" :id="cle" :key="cle" v-model="releve.mesures[cle]" type="number" step="0.1" :min="min" :max="max" :label="`${nom} (${unite})`" :error="releve.errors[`mesures.${cle}`]" />
                <Champ id="note" v-model="releve.note" class="sm:col-span-4" label="Note" :error="releve.errors.note" />
                <Bouton class="mt-7" type="submit" :disabled="releve.processing">Enregistrer</Bouton>
                <InputError class="sm:col-span-5" :message="releve.errors.mesures" />
            </form>
            <TableauSimple :colonnes="colonnesConstantes" :lignes="lignesConstantes" vide="Aucune constante enregistrée." />
        </Carte>
    </PageModule>
</template>
