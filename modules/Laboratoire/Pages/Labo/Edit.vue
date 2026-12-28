<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Trash2 } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import Validation from '@/Components/Validation.vue';
import { peut, peutRoute } from '@/droits';
import { dateHeure } from '@/format';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';

const props = defineProps({ examen: Object, modifiable: Boolean, prelevements: Array, patient: Object, parametres: Array, types: Array, statuts: Array });
const e = props.examen;
const ligne = (r = {}) => ({
    parametre: r.parametre || '', valeur: r.valeur || '', unite: r.unite || '', valeur_min: r.valeur_min ?? '', valeur_max: r.valeur_max ?? '',
    valeur_reference: r.valeur_reference || '', interpretation: r.interpretation || '', anormal: r.anormal || false,
});
const form = useForm({
    patient_id: e.patient_id, modele_examen_id: e.modele_examen_id, type_examen: e.type_examen,
    urgent: !!e.urgent, medecin_prescripteur: e.medecin_prescripteur || '', description: e.description || '', statut: e.statut,
    resultats: (e.resultats.length ? e.resultats : props.parametres).map(ligne),
});
const prelevement = useForm({ nature_prelevement: 'Sang' });
// Un type saisi autrefois reste proposé.
const types = computed(() => [...new Set([...props.types, e.type_examen])]);
const erreur = (i, champ) => form.errors[`resultats.${i}.${champ}`];
const vide = (v) => v === '' || v === null;
const nombre = (r) => Number(String(r.valeur).replace(',', '.').replace(/\s/g, ''));
const chiffre = (r) => !Number.isNaN(nombre(r)) && !(vide(r.valeur_min) && vide(r.valeur_max));
const anormal = (r) => {
    if (!chiffre(r)) return r.anormal;
    const v = nombre(r);
    return (!vide(r.valeur_min) && v < Number(r.valeur_min)) || (!vide(r.valeur_max) && v > Number(r.valeur_max));
};
</script>

<template>
    <PageModule :titre="`Examen ${examen.num_examen}`" :retour="route('labo.index')" largeur="max-w-6xl">
        <template #actions><Imprimer type="echantillon" :id="examen.id" texte="Étiquette du tube" /><Imprimer v-if="examen.valide_le && peut('LABO:PRINT')" genre="document" type="labo" :id="examen.id" texte="Imprimer" /><Bouton v-if="examen.valide_le" externe target="_blank" variante="neutre" :href="route('labo.pdf', examen.id)">Compte rendu PDF</Bouton></template>
        <Carte titre="Prélèvement">
            <p v-if="examen.preleve_le" class="text-sm text-secondary-700">{{ examen.nature_prelevement }}, prélevé le {{ dateHeure(examen.preleve_le) }}.</p>
            <form v-else-if="!examen.valide_le && peutRoute('labo.prelever')" class="flex flex-wrap items-end gap-4" @submit.prevent="prelevement.post(route('labo.prelever', examen.id), { preserveScroll: true })">
                <Champ id="nature_prelevement" v-model="prelevement.nature_prelevement" type="select" label="Nature" :options="prelevements" :error="prelevement.errors.nature_prelevement" />
                <Bouton type="submit" :disabled="prelevement.processing">Enregistrer le prélèvement</Bouton>
            </form>
            <p v-else class="text-sm text-secondary-500">Pas encore enregistré.</p>
        </Carte>
        <form @submit.prevent="form.put(route('labo.update', examen.id))"><fieldset :disabled="!modifiable" class="space-y-6">
            <Carte>
                <div class="grid gap-5 sm:grid-cols-3">
                    <PatientSelect v-model="form.patient_id" class="sm:col-span-3" :initial="patient" :error="form.errors.patient_id" />
                    <Champ id="type_examen" v-model="form.type_examen" type="select" label="Type" :options="types" :error="form.errors.type_examen" />
                    <Champ id="medecin_prescripteur" v-model="form.medecin_prescripteur" label="Médecin prescripteur" :error="form.errors.medecin_prescripteur" />
                    <Champ id="statut" v-model="form.statut" type="select" label="Statut" :options="statuts" :error="form.errors.statut" />
                    <label class="flex items-center gap-2 text-sm text-secondary-700 sm:col-span-3"><input v-model="form.urgent" type="checkbox" class="rounded border-secondary-300"> Urgent</label>
                    <Champ id="description" v-model="form.description" class="sm:col-span-3" type="textarea" label="Remarques" :error="form.errors.description" />
                </div>
            </Carte>
            <Carte titre="Résultats" aide="Un paramètre laissé sans résultat n'est pas enregistré.">
                <template #actions><Bouton v-if="modifiable" variante="neutre" @click="form.resultats.push(ligne())">Ajouter un paramètre</Bouton></template>
                <InputError :message="form.errors.resultats" />
                <p v-if="!form.resultats.length" class="text-sm text-secondary-500">Aucun résultat saisi.</p>
                <div v-for="(r, i) in form.resultats" :key="i" class="mb-4 grid items-start gap-3 border-b border-secondary-100 pb-4 sm:grid-cols-12">
                    <Champ :id="`parametre-${i}`" v-model="r.parametre" class="sm:col-span-3" label="Paramètre" required :error="erreur(i, 'parametre')" />
                    <div class="sm:col-span-2">
                        <Champ :id="`valeur-${i}`" v-model="r.valeur" label="Résultat" :error="erreur(i, 'valeur')" />
                        <p v-if="r.valeur && anormal(r)" class="mt-1 text-xs font-semibold text-danger-700">Hors référence</p>
                        <label v-if="r.valeur && !chiffre(r)" class="mt-1 flex items-center gap-2 text-xs text-secondary-600"><input v-model="r.anormal" type="checkbox" class="rounded border-secondary-300"> Anormal</label>
                    </div>
                    <Champ :id="`unite-${i}`" v-model="r.unite" label="Unité" :error="erreur(i, 'unite')" />
                    <Champ :id="`min-${i}`" v-model="r.valeur_min" type="number" step="any" label="Min" :error="erreur(i, 'valeur_min')" />
                    <Champ :id="`max-${i}`" v-model="r.valeur_max" type="number" step="any" label="Max" :error="erreur(i, 'valeur_max')" />
                    <Champ :id="`reference-${i}`" v-model="r.valeur_reference" class="sm:col-span-1" label="Réf." :error="erreur(i, 'valeur_reference')" />
                    <Champ :id="`interpretation-${i}`" v-model="r.interpretation" class="sm:col-span-2" label="Remarque" :error="erreur(i, 'interpretation')" />
                    <button type="button" class="mt-7 inline-flex h-11 items-center justify-center rounded-xl text-danger-600 hover:bg-danger-50" :aria-label="`Retirer ${r.parametre || 'la ligne'}`" @click="form.resultats.splice(i, 1)"><Trash2 class="h-5 w-5" /></button>
                </div>
            </Carte>
            <div v-if="modifiable" class="flex justify-end gap-3">
                <Bouton variante="neutre" :href="route('labo.index')">Annuler</Bouton>
                <Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton>
            </div>
        </fieldset></form>
        <Validation :piece="examen" valider="labo.valider" avenant="labo.avenant" texte="Valider les résultats" aide="Enregistrez d'abord la saisie. Les résultats deviennent alors visibles dans le dossier et ne changent plus." />
        <InputError v-if="modifiable" :message="$page.props.errors.resultats" />
    </PageModule>
</template>
