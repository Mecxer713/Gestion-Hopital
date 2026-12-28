<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed, ref } from 'vue';
import { AlertTriangle, Plus, Trash2 } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import { peut } from '@/droits';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';

const props = defineProps({ form: Object, produits: Array, patient: Object });
const emit = defineEmits(['envoyer']);

const allergies = ref(props.patient?.allergies || '');
const options = computed(() => [
    { value: null, label: 'Hors pharmacie (saisie libre)' },
    ...props.produits.map((p) => ({ value: p.id, label: `${p.designation_prod} (${Number(p.disponible) || 0} en stock)` })),
]);
const ajouter = () => props.form.lignes.push({ produit_id: null, medicament: '', dose: '', frequence: '', duree: '', quantite: '', instructions: '' });
const erreur = (i, champ) => props.form.errors[`lignes.${i}.${champ}`];
const envoyer = (confirmee, valider = props.form.valider) => {
    props.form.allergie_confirmee = confirmee;
    props.form.valider = valider;
    emit('envoyer');
};
if (!props.form.lignes.length) ajouter();
</script>

<template>
    <form class="space-y-6" @submit.prevent="envoyer(false, peut('ORDONNANCES:VALIDATE'))">
        <Carte titre="Patient et prescripteur">
            <div class="grid gap-5 sm:grid-cols-3">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-3" :initial="patient" :error="form.errors.patient_id" @choisi="(p) => (allergies = p?.allergies || '')" />
                <p v-if="allergies" class="flex items-start gap-2 rounded-xl border border-danger-200 bg-danger-50 p-3 text-sm text-danger-700 sm:col-span-3"><AlertTriangle class="h-5 w-5 flex-shrink-0" /><span><strong>Allergies :</strong> {{ allergies }}</span></p>
                <Champ id="nom_medecin" v-model="form.nom_medecin" label="Médecin" required :error="form.errors.nom_medecin" />
                <Champ id="datedes" v-model="form.datedes" type="date" label="Date" required :error="form.errors.datedes" />
                <Champ id="poids" v-model="form.poids" type="number" min="0.2" step="0.01" label="Poids (kg)" placeholder="Facultatif" :error="form.errors.poids" />
            </div>
        </Carte>

        <Carte titre="Médicaments">
            <div v-for="(ligne, i) in form.lignes" :key="i" class="mb-5 grid items-start gap-3 border-b border-secondary-100 pb-5 sm:grid-cols-12">
                <Champ :id="`produit-${i}`" v-model="ligne.produit_id" type="select" :class="ligne.produit_id ? 'sm:col-span-9' : 'sm:col-span-5'" label="Médicament" :options="options" :error="erreur(i, 'produit_id')" />
                <Champ v-if="!ligne.produit_id" :id="`medicament-${i}`" v-model="ligne.medicament" class="sm:col-span-4" label="Nom du médicament" required :error="erreur(i, 'medicament')" />
                <Champ :id="`quantite-${i}`" v-model="ligne.quantite" class="sm:col-span-2" type="number" min="1" label="Quantité totale" required :error="erreur(i, 'quantite')" />
                <button type="button" class="mt-7 inline-flex h-11 items-center justify-center rounded-xl text-danger-600 hover:bg-danger-50 disabled:opacity-30" :disabled="form.lignes.length === 1" :aria-label="`Retirer le médicament ${i + 1}`" @click="form.lignes.splice(i, 1)"><Trash2 class="h-5 w-5" /></button>
                <Champ :id="`dose-${i}`" v-model="ligne.dose" class="sm:col-span-3" label="Dose" required placeholder="1 comprimé de 500 mg" :error="erreur(i, 'dose')" />
                <Champ :id="`frequence-${i}`" v-model="ligne.frequence" class="sm:col-span-3" label="Fréquence" required placeholder="3 fois par jour" :error="erreur(i, 'frequence')" />
                <Champ :id="`duree-${i}`" v-model="ligne.duree" class="sm:col-span-2" label="Durée" placeholder="7 jours" :error="erreur(i, 'duree')" />
                <Champ :id="`instructions-${i}`" v-model="ligne.instructions" class="sm:col-span-4" label="Instructions" placeholder="Après le repas" :error="erreur(i, 'instructions')" />
            </div>
            <InputError :message="form.errors.lignes" />
            <Bouton variante="neutre" @click="ajouter"><Plus class="h-4 w-4" /> Ajouter un médicament</Bouton>
        </Carte>

        <div v-if="form.errors.allergie" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-danger-700" role="alert">
            <p class="font-semibold">{{ form.errors.allergie }}</p>
            <p class="mt-1 text-sm">Changez le médicament, ou confirmez que vous le prescrivez en connaissance de cause. L'alerte restera notée sur l'ordonnance.</p>
            <Bouton class="mt-3" variante="danger" :disabled="form.processing" @click="envoyer(true)">Prescrire malgré l'alerte</Bouton>
        </div>
        <p class="text-xs text-secondary-500">L'alerte d'allergie compare seulement des noms de médicaments. Elle ne remplace pas la vérification du prescripteur.</p>

        <div class="flex justify-end gap-3">
            <Bouton variante="neutre" :href="route('ordonnances.index')">Annuler</Bouton>
            <Bouton v-if="peut('ORDONNANCES:VALIDATE')" variante="neutre" :disabled="form.processing" @click="$event.target.closest('form').reportValidity() && envoyer(false, false)">Garder en brouillon</Bouton>
            <Bouton type="submit" :disabled="form.processing">{{ peut('ORDONNANCES:VALIDATE') ? 'Valider et transmettre à la pharmacie' : 'Enregistrer le brouillon' }}</Bouton>
        </div>
    </form>
</template>
