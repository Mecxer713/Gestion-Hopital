<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { aujourdhui, date, dateHeure } from '@/format';

const props = defineProps({ grossesse: Object, age: String, listes: Object, praticien: String, soignant: Boolean });
const enCours = computed(() => props.grossesse.statut === 'En cours');
const vierge = () => ({ type: enCours.value ? 'Prénatale' : 'Postnatale', date: aujourdhui(), poids: null, ta_systolique: null, ta_diastolique: null, hauteur_uterine: null, coeur_foetal: null, albuminurie: '', observations: '', prochaine_visite: '' });
const visite = useForm(vierge());
const enregistrer = () => visite.transform((d) => ({ ...d, type: vierge().type })).post(route('maternite.visite', props.grossesse.id), { preserveScroll: true, onSuccess: () => Object.assign(visite, vierge()) });
const suivi = useForm({ terme_prevu: props.grossesse.terme_prevu, gestite: props.grossesse.gestite, parite: props.grossesse.parite, risques: props.grossesse.risques || '' });
const enfant = () => ({ sexe: '', etat: 'Vivant', poids: null, taille: null, apgar_1: null, apgar_5: null });
const naissance = useForm({ date: '', mode: 'Voie basse', etat_mere: 'Bon', pertes_sang: null, complications: '', praticien: props.praticien, enfants: [enfant()] });
const saisie = ref(null); // accouchement, fin ou suivi
const fin = useForm({ motif_fin: '' });
const fermer = { preserveScroll: true, onSuccess: () => { saisie.value = null; } };
const choix = (liste) => [{ value: '', label: 'Choisir' }, ...liste];
</script>

<template>
    <PageModule :titre="grossesse.patient.nom_pat" :sous-titre="enCours ? `Grossesse de ${age}, terme prévu le ${date(grossesse.terme_prevu)}` : `Suivi terminé : ${grossesse.statut.toLowerCase()}`" :retour="route('maternite.index')" largeur="max-w-6xl">
        <template v-if="soignant && enCours" #actions>
            <Bouton variante="neutre" @click="saisie = saisie === 'suivi' ? null : 'suivi'">Corriger le suivi</Bouton>
            <Bouton variante="neutre" @click="saisie = saisie === 'fin' ? null : 'fin'">Clore sans accouchement</Bouton>
            <Bouton @click="saisie = saisie === 'accouchement' ? null : 'accouchement'">Enregistrer l'accouchement</Bouton>
        </template>
        <p v-if="grossesse.risques" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><strong>Facteurs de risque :</strong> {{ grossesse.risques }}</p>
        <Carte>
            <dl class="grid gap-4 text-sm sm:grid-cols-5">
                <div><dt class="text-xs text-secondary-500">Dossier</dt><dd><Link class="text-primary-600 hover:underline" :href="route('patients.show', grossesse.patient.id)">{{ grossesse.patient.num_dossier }}</Link></dd></div>
                <div><dt class="text-xs text-secondary-500">Âge</dt><dd>{{ grossesse.patient.age_pat }} ans</dd></div>
                <div><dt class="text-xs text-secondary-500">Groupe sanguin</dt><dd>{{ grossesse.patient.groupe_sanguin || 'Inconnu' }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Gestité, parité</dt><dd>{{ grossesse.gestite ?? '?' }}, {{ grossesse.parite ?? '?' }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Allergies</dt><dd>{{ grossesse.patient.allergies || 'Aucune notée' }}</dd></div>
            </dl>
        </Carte>
        <Carte v-if="saisie === 'suivi'" titre="Corriger le suivi">
            <form class="grid items-start gap-5 sm:grid-cols-3" @submit.prevent="suivi.put(route('maternite.update', grossesse.id), fermer)">
                <Champ id="s_terme" v-model="suivi.terme_prevu" type="date" label="Terme prévu" required :error="suivi.errors.terme_prevu" />
                <Champ id="s_gestite" v-model="suivi.gestite" type="number" label="Gestité" :error="suivi.errors.gestite" />
                <Champ id="s_parite" v-model="suivi.parite" type="number" label="Parité" :error="suivi.errors.parite" />
                <Champ id="s_risques" v-model="suivi.risques" type="textarea" class="sm:col-span-3" label="Facteurs de risque" :error="suivi.errors.risques" />
                <div class="flex justify-end sm:col-span-3"><Bouton type="submit" :disabled="suivi.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte v-if="saisie === 'fin'" titre="Clore sans accouchement">
            <form class="flex items-end gap-4" @submit.prevent="fin.post(route('maternite.clore', grossesse.id), fermer)"><Champ id="motif_fin" v-model="fin.motif_fin" class="grow" label="Motif" required placeholder="Fausse couche, accouchement ailleurs" :error="fin.errors.motif_fin" /><Bouton type="submit" variante="danger" :disabled="fin.processing">Clore</Bouton></form>
        </Carte>
        <Carte v-if="saisie === 'accouchement'" titre="Accouchement">
            <form class="grid items-start gap-5 sm:grid-cols-3" @submit.prevent="naissance.post(route('maternite.accoucher', grossesse.id), fermer)">
                <Champ id="a_date" v-model="naissance.date" type="datetime-local" label="Date et heure" required :error="naissance.errors.date" />
                <Champ id="a_mode" v-model="naissance.mode" type="select" label="Mode" :options="listes.modes" :error="naissance.errors.mode" />
                <Champ id="a_praticien" v-model="naissance.praticien" label="Praticien" required :error="naissance.errors.praticien" />
                <Champ id="a_mere" v-model="naissance.etat_mere" type="select" label="État de la mère" :options="listes.etats_mere" :error="naissance.errors.etat_mere" />
                <Champ id="a_pertes" v-model="naissance.pertes_sang" type="number" min="0" label="Pertes de sang (ml)" :error="naissance.errors.pertes_sang" />
                <Champ id="a_complications" v-model="naissance.complications" type="textarea" class="sm:col-span-3" label="Complications" :error="naissance.errors.complications" />
                <fieldset v-for="(e, i) in naissance.enfants" :key="i" class="rounded-xl border border-secondary-200 p-4 sm:col-span-3">
                    <legend class="px-2 text-sm font-semibold">Enfant {{ i + 1 }}</legend>
                    <div class="grid items-start gap-4 sm:grid-cols-6">
                        <Champ :id="`e${i}_sexe`" v-model="e.sexe" type="select" label="Sexe" required :options="[{ value: '', label: 'Choisir' }, { value: 'F', label: 'Fille' }, { value: 'M', label: 'Garçon' }]" :error="naissance.errors[`enfants.${i}.sexe`]" />
                        <Champ :id="`e${i}_etat`" v-model="e.etat" type="select" label="État" :options="listes.etats" />
                        <Champ :id="`e${i}_poids`" v-model="e.poids" type="number" label="Poids (g)" required :error="naissance.errors[`enfants.${i}.poids`]" />
                        <Champ :id="`e${i}_taille`" v-model="e.taille" type="number" label="Taille (cm)" :error="naissance.errors[`enfants.${i}.taille`]" />
                        <Champ :id="`e${i}_a1`" v-model="e.apgar_1" type="number" min="0" max="10" label="Apgar 1 min" :error="naissance.errors[`enfants.${i}.apgar_1`]" />
                        <Champ :id="`e${i}_a5`" v-model="e.apgar_5" type="number" min="0" max="10" label="Apgar 5 min" :error="naissance.errors[`enfants.${i}.apgar_5`]" />
                    </div>
                    <button v-if="naissance.enfants.length > 1" type="button" class="mt-3 text-sm text-danger-600 hover:underline" @click="naissance.enfants.splice(i, 1)">Retirer</button>
                </fieldset>
                <InputError class="sm:col-span-3" :message="naissance.errors.enfants" />
                <div class="flex justify-between sm:col-span-3"><Bouton variante="neutre" :disabled="naissance.enfants.length >= 6" @click="naissance.enfants.push(enfant())">Ajouter un enfant</Bouton><Bouton type="submit" :disabled="naissance.processing">Enregistrer l'accouchement</Bouton></div>
            </form>
        </Carte>
        <Carte v-if="grossesse.accouchement" :titre="`Accouchement du ${dateHeure(grossesse.accouchement.date)}`" :aide="`${grossesse.accouchement.mode}, à ${age}, par ${grossesse.accouchement.praticien}. État de la mère : ${grossesse.accouchement.etat_mere.toLowerCase()}.`">
            <p v-if="grossesse.accouchement.complications" class="mb-4 whitespace-pre-line text-sm">{{ grossesse.accouchement.complications }}</p>
            <TableauSimple :colonnes="[{ key: 'enfant', label: 'Enfant' }, { key: 'sexe', label: 'Sexe' }, { key: 'etat', label: 'État' }, { key: 'poids', label: 'Poids (g)', droite: true }, { key: 'taille', label: 'Taille (cm)', droite: true }, { key: 'apgar', label: 'Apgar 1 et 5 min', droite: true }]" :lignes="grossesse.accouchement.enfants">
                <template #enfant="{ ligne }"><Link v-if="ligne.patient" class="text-primary-600 hover:underline" :href="route('patients.show', ligne.patient.id)">{{ ligne.patient.nom_pat }}</Link><template v-else>Enfant {{ ligne.rang }}</template></template>
                <template #apgar="{ ligne }">{{ ligne.apgar_1 ?? '?' }} et {{ ligne.apgar_5 ?? '?' }}</template>
            </TableauSimple>
        </Carte>
        <p v-if="grossesse.motif_fin" class="text-sm text-secondary-600">Motif de fin : {{ grossesse.motif_fin }}</p>
        <Carte titre="Visites">
            <TableauSimple :colonnes="[{ key: 'date', label: 'Date' }, { key: 'age', label: 'Grossesse' }, { key: 'poids', label: 'Poids (kg)', droite: true }, { key: 'ta', label: 'Tension', droite: true }, { key: 'hauteur_uterine', label: 'Hauteur utérine (cm)', droite: true }, { key: 'coeur_foetal', label: 'Cœur fœtal', droite: true }, { key: 'albuminurie', label: 'Albuminurie' }, { key: 'observations', label: 'Observations' }, { key: 'auteur', label: 'Soignant' }]" :lignes="grossesse.suivis" vide="Aucune visite.">
                <template #date="{ ligne }">{{ date(ligne.date) }}</template>
                <template #age="{ ligne }">{{ ligne.age ?? 'Après la naissance' }}</template>
                <template #ta="{ ligne }">{{ ligne.ta_systolique ? `${ligne.ta_systolique}/${ligne.ta_diastolique ?? '?'}` : '' }}</template>
                <template #auteur="{ ligne }">{{ ligne.auteur?.name }}</template>
            </TableauSimple>
            <form v-if="soignant && grossesse.statut !== 'Interrompue'" class="mt-6 grid items-start gap-4 border-t border-secondary-100 pt-6 sm:grid-cols-4" @submit.prevent="enregistrer">
                <Champ id="v_date" v-model="visite.date" type="date" label="Date" required :max="aujourdhui()" :error="visite.errors.date || visite.errors.type" />
                <Champ id="v_poids" v-model="visite.poids" type="number" step="0.1" label="Poids (kg)" :error="visite.errors.poids" />
                <Champ id="v_tas" v-model="visite.ta_systolique" type="number" label="Tension, maximum" :error="visite.errors.ta_systolique" />
                <Champ id="v_tad" v-model="visite.ta_diastolique" type="number" label="Tension, minimum" :error="visite.errors.ta_diastolique" />
                <template v-if="enCours">
                    <Champ id="v_hu" v-model="visite.hauteur_uterine" type="number" label="Hauteur utérine (cm)" :error="visite.errors.hauteur_uterine" />
                    <Champ id="v_bcf" v-model="visite.coeur_foetal" type="number" label="Cœur fœtal (/min)" :error="visite.errors.coeur_foetal" />
                    <Champ id="v_alb" v-model="visite.albuminurie" type="select" label="Albuminurie" :options="choix(listes.albuminurie)" :error="visite.errors.albuminurie" />
                </template>
                <Champ id="v_prochaine" v-model="visite.prochaine_visite" type="date" label="Prochaine visite" :error="visite.errors.prochaine_visite" />
                <Champ id="v_obs" v-model="visite.observations" type="textarea" class="sm:col-span-4" label="Observations" :error="visite.errors.observations" />
                <div class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="visite.processing">Ajouter la visite</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
