<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { AlertTriangle } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import Cellule from '@modules/Patients/Components/Cellule.vue';
import { peut } from '@/droits';
import { date } from '@/format';

const props = defineProps({ complement: Array, patient: Object, soignant: Boolean, dossier: Array, avis: Array });

// Une rubrique par module actif : { cle, titre, colonnes, lignes, action }.
const actif = ref(props.dossier[0]?.cle);
const section = computed(() => props.dossier.find((s) => s.cle === actif.value));
const actions = computed(() => props.dossier.filter((s) => s.action?.entete).map((s) => s.action));
const medical = useForm({ groupe_sanguin: props.patient.groupe_sanguin ?? null, allergies: props.patient.allergies || '', antecedents: props.patient.antecedents || '' });
const identite = computed(() => [
    ['Âge', props.patient.age_texte + (props.patient.date_naissance_estimee ? ' (estimé)' : '')],
    ['Date de naissance', props.patient.date_naissance_estimee ? 'Inconnue' : date(props.patient.date_naissance)],
    ['Sexe', { F: 'Féminin', M: 'Masculin' }[props.patient.sexe]],
    ['Identifiant national de santé', props.patient.ins && `${props.patient.ins} (${props.patient.ins_verifie_le ? `vérifié le ${date(props.patient.ins_verifie_le)}` : 'non vérifié'})`],
    ['Groupe sanguin', props.patient.groupe_sanguin],
    ['Téléphone', props.patient.tel_pat],
    ['E-mail', props.patient.email],
    ['Adresse', props.patient.adresse_pat],
    ['À prévenir', [props.patient.contact_urgence_nom, props.patient.contact_urgence_tel].filter(Boolean).join(' · ')],
    ['Prise en charge', props.patient.entreprise || props.patient.type_pat],
    ...props.complement.filter((c) => c.type !== 'section').map((c) => [c.libelle, c.texte]),
].filter(([, valeur]) => valeur));
</script>

<template>
    <PageModule :titre="patient.nom_pat" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('patients.index')">
        <template #actions>
            <Bouton variante="neutre" :href="route('patients.edit', patient.id)">Modifier</Bouton>
            <Imprimer type="patient" :id="patient.id" />
            <Imprimer type="bracelet" :id="patient.id" texte="Bracelet" />
            <Bouton v-for="a in actions" :key="a.url" :variante="a.principale ? 'primaire' : 'neutre'" :href="a.url">{{ a.texte }}</Bouton>
        </template>

        <div v-if="soignant && patient.allergies" class="flex items-start gap-3 rounded-2xl border border-danger-200 bg-danger-50 p-4 text-danger-700" role="alert">
            <AlertTriangle class="mt-0.5 h-5 w-5 flex-shrink-0" />
            <div><strong>Allergies</strong><p class="whitespace-pre-line text-sm">{{ patient.allergies }}</p></div>
        </div>

        <div v-for="a in avis" :key="a.texte" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warning-200 bg-warning-50 p-4 text-sm text-warning-800">
            <span>{{ a.texte }}</span>
            <Bouton v-if="a.url" variante="neutre" :href="a.url">{{ a.action }}</Bouton>
        </div>

        <Carte titre="Identité">
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="[libelle, valeur] in identite" :key="libelle">
                    <dt class="text-xs font-medium text-secondary-500">{{ libelle }}</dt>
                    <dd class="text-sm text-secondary-900 break-words">{{ valeur }}</dd>
                </div>
            </dl>
            <div v-if="soignant && patient.antecedents" class="mt-4 border-t border-secondary-100 pt-4">
                <p class="text-xs font-medium text-secondary-500">Antécédents</p>
                <p class="whitespace-pre-line text-sm text-secondary-900">{{ patient.antecedents }}</p>
            </div>
        </Carte>

        <Carte v-if="peut('ANTECEDENTS:UPDATE') && !peut('PATIENTS:UPDATE')" titre="Mettre à jour les informations médicales">
            <form class="grid items-start gap-5 sm:grid-cols-2" @submit.prevent="medical.put(route('patients.antecedents', patient.id), { preserveScroll: true })">
                <Champ id="groupe_sanguin" v-model="medical.groupe_sanguin" type="select" label="Groupe sanguin" :options="[{ value: null, label: 'Inconnu' }, 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']" :error="medical.errors.groupe_sanguin" />
                <Champ id="allergies" v-model="medical.allergies" type="textarea" class="sm:col-span-2" label="Allergies" aide="Une par ligne. Comparées au nom des médicaments lors de la prescription." :error="medical.errors.allergies" />
                <Champ id="antecedents" v-model="medical.antecedents" type="textarea" class="sm:col-span-2" label="Antécédents" :error="medical.errors.antecedents" />
                <div class="flex justify-end sm:col-span-2"><Bouton type="submit" :disabled="medical.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>

        <Carte v-if="section">
            <div class="mb-4 flex flex-wrap gap-1 border-b border-secondary-200" role="tablist">
                <button v-for="s in dossier" :key="s.cle" type="button" role="tab" :aria-selected="actif === s.cle" class="-mb-px border-b-2 px-3 py-2 text-sm font-medium" :class="actif === s.cle ? 'border-primary-600 text-primary-700' : 'border-transparent text-secondary-500 hover:text-secondary-800'" @click="actif = s.cle">
                    {{ s.titre }} ({{ s.lignes.length }})
                </button>
            </div>
            <div v-if="section.action && !section.action.entete" class="mb-3 flex justify-end"><Bouton variante="neutre" :href="section.action.url">{{ section.action.texte }}</Bouton></div>
            <TableauSimple :key="actif" :colonnes="section.colonnes" :lignes="section.lignes" vide="Rien d'enregistré pour ce patient.">
                <template v-for="c in section.colonnes" :key="c.key" #[c.key]="{ ligne }"><Cellule :colonne="c" :ligne="ligne" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
