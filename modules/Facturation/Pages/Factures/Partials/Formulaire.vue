<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed, ref } from 'vue';
import { Plus, Trash2 } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';
import { montant } from '@/format';

const props = defineProps({ form: Object, devises: Array, tarifs: Array, categories: Array, patient: Object, annuler: String });
defineEmits(['envoyer']);

const payeurs = ref(props.patient?.payeurs || []);
const tarifsDevise = computed(() => props.tarifs.filter((t) => t.devise === props.form.devise));
const total = computed(() => props.form.lignes.reduce((s, l) => s + Math.round(l.quantite * l.prix_unitaire * 100) / 100, 0));
// Aperçu : le serveur refait le calcul à l'enregistrement.
const parts = computed(() => {
    const liste = [];
    for (const l of props.form.lignes) {
        const programme = props.tarifs.find((t) => t.id === l.tarif_id)?.programme;
        if (!programme) continue;
        const part = liste.find((p) => p.nom === programme.nom_entrep) || liste[liste.push({ nom: programme.nom_entrep, montant: 0 }) - 1];
        part.montant += l.quantite * l.prix_unitaire;
    }
    const base = total.value - liste.reduce((s, p) => s + p.montant, 0);
    let reste = base;
    for (const p of props.form.convention ? payeurs.value : []) {
        const montant = Math.min(reste, Math.round(base * p.taux) / 100);
        reste -= montant;
        liste.push({ nom: `${p.nom} (${p.taux} %)`, montant });
    }
    return liste;
});
const aPayer = computed(() => total.value - parts.value.reduce((s, p) => s + p.montant, 0));

const ajouter = () => props.form.lignes.push({ tarif_id: null, categorie: 'Consultation', libelle: '', quantite: 1, prix_unitaire: '' });
const choisirTarif = (ligne) => {
    const tarif = props.tarifs.find((t) => t.id === ligne.tarif_id);
    if (tarif) Object.assign(ligne, { libelle: tarif.libelle, categorie: tarif.categorie, prix_unitaire: Number(tarif.prix) });
};
// Un tarif n'existe que dans sa devise.
const changerDevise = () => props.form.lignes.forEach((l) => {
    if (l.tarif_id) Object.assign(l, { tarif_id: null, prix_unitaire: '' });
});
const erreur = (i, champ) => props.form.errors[`lignes.${i}.${champ}`];
if (!props.form.lignes.length) ajouter();
</script>

<template>
    <form class="space-y-6" @submit.prevent="$emit('envoyer')">
        <Carte titre="Patient">
            <div class="grid gap-5 sm:grid-cols-2">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-2" :initial="patient" :error="form.errors.patient_id" @choisi="(p) => (payeurs = p?.payeurs || [])" />
                <Champ v-if="!form.patient_id" id="nom_patient" v-model="form.nom_patient" class="sm:col-span-2" label="Ou nom d'une personne sans dossier" :required="!form.patient_id" :error="form.errors.nom_patient" />
                <Champ id="date_facture" v-model="form.date_facture" type="date" label="Date" required :error="form.errors.date_facture" />
                <Champ id="devise" v-model="form.devise" type="select" label="Devise" :options="devises" :error="form.errors.devise" @change="changerDevise" />
            </div>
        </Carte>

        <Carte titre="Prestations" aide="Choisissez un tarif de l'hôpital, ou saisissez une ligne libre.">
            <div v-for="(ligne, i) in form.lignes" :key="i" class="mb-4 grid items-start gap-3 border-b border-secondary-100 pb-4 sm:grid-cols-12">
                <Champ :id="`tarif-${i}`" v-model="ligne.tarif_id" class="sm:col-span-3" type="select" label="Tarif" :options="[{ value: null, label: 'Ligne libre' }, ...tarifsDevise.map((t) => ({ value: t.id, label: `${t.libelle} (${montant(t.prix)})` }))]" :error="erreur(i, 'tarif_id')" @change="choisirTarif(ligne)" />
                <Champ :id="`libelle-${i}`" v-model="ligne.libelle" class="sm:col-span-3" label="Désignation" required :disabled="!!ligne.tarif_id" :error="erreur(i, 'libelle')" />
                <Champ :id="`categorie-${i}`" v-model="ligne.categorie" class="sm:col-span-2" type="select" label="Service" :options="categories" :disabled="!!ligne.tarif_id" :error="erreur(i, 'categorie')" />
                <Champ :id="`quantite-${i}`" v-model="ligne.quantite" type="number" min="0.01" step="0.01" label="Quantité" required :error="erreur(i, 'quantite')" />
                <Champ :id="`prix-${i}`" v-model="ligne.prix_unitaire" class="sm:col-span-2" type="number" min="0" step="0.01" label="Prix unitaire" required :disabled="!!ligne.tarif_id" :error="erreur(i, 'prix_unitaire')" />
                <button type="button" class="mt-7 inline-flex h-11 items-center justify-center rounded-xl text-danger-600 hover:bg-danger-50 disabled:opacity-30" :disabled="form.lignes.length === 1" :aria-label="`Retirer la ligne ${i + 1}`" @click="form.lignes.splice(i, 1)"><Trash2 class="h-5 w-5" /></button>
            </div>
            <InputError :message="form.errors.lignes" />
            <div class="flex flex-wrap items-start justify-between gap-4">
                <Bouton variante="neutre" @click="ajouter"><Plus class="h-4 w-4" /> Ajouter une ligne</Bouton>
                <dl class="ml-auto w-full max-w-xs space-y-1 text-sm text-secondary-600">
                    <div class="flex justify-between"><dt>Total</dt><dd class="tabular-nums">{{ montant(total, form.devise) }}</dd></div>
                    <div v-if="payeurs.length"><label class="flex items-center gap-2"><input v-model="form.convention" type="checkbox" class="rounded border-secondary-300 text-primary-600"> Appliquer les couvertures du patient</label></div>
                    <div v-for="p in parts" :key="p.nom" class="flex justify-between gap-3"><dt>{{ p.nom }}</dt><dd class="tabular-nums">- {{ montant(p.montant, form.devise) }}</dd></div>
                    <div class="flex justify-between border-t border-secondary-200 pt-2 text-lg font-bold text-secondary-900"><dt>À payer</dt><dd class="tabular-nums">{{ montant(aPayer, form.devise) }}</dd></div>
                </dl>
            </div>
        </Carte>

        <div class="flex justify-end gap-3">
            <Bouton variante="neutre" :href="annuler">Annuler</Bouton>
            <Bouton type="submit" :disabled="form.processing">Enregistrer la facture</Bouton>
        </div>
    </form>
</template>
