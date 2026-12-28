<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import Validation from '@/Components/Validation.vue';
import FormulaireIntervention from '@modules/Bloc/Components/FormulaireIntervention.vue';
import { peutRoute } from '@/droits';
import { dateHeure } from '@/format';

const props = defineProps({ intervention: Object, liste: Object, salles: Array, medecins: Array, personnel: Array, types: Array, anesthesies: Array, fonctions: Array });
const i = props.intervention;
const minutes = (a, b) => Math.round((new Date(b.replace(' ', 'T')) - new Date(a.replace(' ', 'T'))) / 60000);
const programme = useForm({ partie: 'programme', intitule: i.intitule, type: i.type, anesthesie: i.anesthesie, salle_id: i.salle_id, chirurgien_id: i.chirurgien_id, debut: i.debut.replace(' ', 'T'), duree: minutes(i.debut, i.fin), urgente: i.urgente, equipe: i.equipe.map((m) => ({ user_id: m.id, fonction: m.pivot.fonction })) });
const preparation = useForm({ partie: 'preparation', preparation: { asa: null, jeun: false, consentement: false, bilan: false, groupe: '', note: '', ...i.preparation } });
const compte = useForm({ partie: 'compte_rendu', compte_rendu: i.compte_rendu || '', consignes: i.consignes || '' });
const coches = reactive({ anesthesie: [], incision: [], sortie: [] });
const controle = useForm({ points: [] });
const signer = (phase) => controle.transform(() => ({ points: coches[phase] })).post(route('bloc.controler', [i.id, phase]), { preserveScroll: true });
const aFaire = (phase) => !props.intervention.controles?.[phase] && peutRoute('bloc.controler') && (phase === 'anesthesie' ? props.intervention.statut === 'Programmée' : props.intervention.statut === 'En cours' && (phase === 'incision' || props.intervention.controles?.incision));
const etape = useForm({});
const annuler = () => { const motif_annulation = prompt('Pourquoi annuler cette intervention ?'); if (motif_annulation) router.patch(route('bloc.annuler', i.id), { motif_annulation }, { preserveScroll: true }); };
const envoyer = (form) => form.put(route('bloc.update', i.id), { preserveScroll: true });
</script>

<template>
    <PageModule :titre="intervention.intitule" :sous-titre="`${intervention.numero}, ${intervention.patient.nom_pat}, dossier ${intervention.patient.num_dossier}`" :retour="route('bloc.index')" largeur="max-w-5xl">
        <template #actions>
            <Bouton variante="neutre" :href="route('patients.show', intervention.patient.id)">Dossier du patient</Bouton>
            <Bouton v-if="intervention.statut === 'Programmée' && peutRoute('bloc.annuler')" variante="neutre" @click="annuler">Annuler</Bouton>
            <Bouton v-if="intervention.statut === 'Programmée' && peutRoute('bloc.commencer')" :disabled="etape.processing || !intervention.controles?.anesthesie" @click="etape.post(route('bloc.commencer', i.id), { preserveScroll: true })">Commencer</Bouton>
        </template>
        <p v-if="intervention.patient.allergies" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm font-semibold text-danger-800">Allergies : {{ intervention.patient.allergies }}</p>
        <Carte>
            <p class="text-sm text-secondary-700"><strong>{{ intervention.statut }}</strong><template v-if="intervention.motif_annulation"> : {{ intervention.motif_annulation }}</template>. {{ dateHeure(intervention.debut) }}, {{ intervention.salle.nom }}, {{ intervention.chirurgien.name }}<template v-for="m in intervention.equipe" :key="m.id">, {{ m.name }} ({{ m.pivot.fonction.toLowerCase() }})</template>.<template v-if="intervention.commencee_le"> Commencée le {{ dateHeure(intervention.commencee_le) }}.</template></p>
            <InputError class="mt-2" :message="etape.errors.controle || controle.errors.controle || compte.errors.controle || $page.props.errors.partie || $page.props.errors.validation" />
        </Carte>
        <Carte v-if="intervention.statut === 'Programmée' && peutRoute('bloc.update')" titre="Programme">
            <form class="grid items-start gap-5 sm:grid-cols-4" @submit.prevent="envoyer(programme)">
                <FormulaireIntervention v-bind="{ form: programme, salles, medecins, personnel, types, anesthesies, fonctions }" />
                <div class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="programme.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte v-if="intervention.statut !== 'Annulée'" titre="Avant l'opération">
            <form @submit.prevent="envoyer(preparation)">
                <fieldset class="grid items-start gap-5 sm:grid-cols-4" :disabled="intervention.statut !== 'Programmée' || !peutRoute('bloc.update')">
                    <Champ id="asa" v-model="preparation.preparation.asa" type="select" label="Score ASA" :options="[{ value: null, label: 'Non évalué' }, 1, 2, 3, 4, 5, 6]" />
                    <Champ id="groupe" v-model="preparation.preparation.groupe" label="Groupe sanguin" />
                    <div class="mt-2 space-y-2 text-sm text-secondary-700 sm:col-span-2">
                        <label v-for="[cle, texte] in [['consentement', 'Consentement signé'], ['jeun', 'Patient à jeun'], ['bilan', 'Bilan préopératoire vu']]" :key="cle" class="flex items-center gap-3"><input v-model="preparation.preparation[cle]" type="checkbox" class="rounded border-secondary-300 text-primary-600">{{ texte }}</label>
                    </div>
                    <Champ id="note" v-model="preparation.preparation.note" class="sm:col-span-4" type="textarea" label="Notes, traitements à arrêter, risques" />
                    <div v-if="intervention.statut === 'Programmée' && peutRoute('bloc.update')" class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="preparation.processing">Enregistrer</Bouton></div>
                </fieldset>
            </form>
        </Carte>
        <Carte v-if="intervention.statut !== 'Annulée'" titre="Liste de contrôle de sécurité" aide="D'après la liste de l'Organisation mondiale de la santé. Chaque phase est signée avant de passer à la suite.">
            <div class="grid gap-6 lg:grid-cols-3">
                <section v-for="([titre, points], phase) in liste" :key="phase">
                    <h3 class="font-semibold text-secondary-900">{{ titre }}</h3>
                    <p v-if="intervention.controles?.[phase]" class="mt-1 text-sm text-emerald-700">Signé par {{ intervention.controles[phase].par }} le {{ dateHeure(intervention.controles[phase].le) }}</p>
                    <ul class="mt-3 space-y-2 text-sm text-secondary-700">
                        <li v-for="(point, n) in points" :key="n"><label class="flex items-start gap-3"><input v-if="aFaire(phase)" v-model="coches[phase]" type="checkbox" :value="n" class="mt-0.5 rounded border-secondary-300 text-primary-600">{{ point }}</label></li>
                    </ul>
                    <Bouton v-if="aFaire(phase)" class="mt-4" :disabled="controle.processing || coches[phase].length !== points.length" @click="signer(phase)">Signer</Bouton>
                </section>
            </div>
        </Carte>
        <Carte v-if="['En cours', 'Terminée'].includes(intervention.statut)" titre="Compte rendu et suites">
            <fieldset :disabled="!!intervention.valide_le || !peutRoute('bloc.terminer')" class="space-y-5">
                <Champ id="compte_rendu" v-model="compte.compte_rendu" type="textarea" rows="8" label="Compte rendu opératoire" :error="compte.errors.compte_rendu" />
                <Champ id="consignes" v-model="compte.consignes" type="textarea" label="Consignes après l'opération" :error="compte.errors.consignes" />
            </fieldset>
            <div v-if="!intervention.valide_le && peutRoute('bloc.terminer')" class="mt-5 flex justify-end gap-3">
                <Bouton variante="neutre" :disabled="compte.processing" @click="envoyer(compte)">Enregistrer</Bouton>
                <Bouton v-if="intervention.statut === 'En cours'" :disabled="compte.processing || !intervention.controles?.sortie" @click="compte.post(route('bloc.terminer', i.id), { preserveScroll: true })">Terminer l'intervention</Bouton>
            </div>
        </Carte>
        <Validation v-if="intervention.statut === 'Terminée'" :piece="intervention" valider="bloc.valider" avenant="bloc.avenant" texte="Signer le compte rendu" />
    </PageModule>
</template>
