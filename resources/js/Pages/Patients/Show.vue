<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { AlertTriangle } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, dateHeure, montant, teinte } from '@/format';

const props = defineProps({ patient: Object, soignant: Boolean, dossier: Object });

const sections = {
    consultations: { titre: 'Consultations', colonnes: [{ key: 'dateCreation', label: 'Date' }, { key: 'observation', label: 'Observation' }, { key: 'constantes', label: 'Constantes' }, { key: 'lien', label: '' }] },
    ordonnances: { titre: 'Ordonnances', colonnes: [{ key: 'datedes', label: 'Date' }, { key: 'num_ordonnance', label: 'Numéro' }, { key: 'medicaments', label: 'Médicaments' }, { key: 'nom_medecin', label: 'Médecin' }] },
    examens: { titre: 'Examens', colonnes: [{ key: 'created_at', label: 'Date' }, { key: 'type_examen', label: 'Examen' }, { key: 'resultats', label: 'Résultats' }, { key: 'statut', label: 'Statut' }] },
    hebergements: { titre: 'Séjours', colonnes: [{ key: 'dateCreation', label: 'Entrée' }, { key: 'dateSortie', label: 'Sortie' }, { key: 'numero', label: 'Chambre' }, { key: 'motif', label: 'Motif' }] },
    factures: { titre: 'Factures', colonnes: [{ key: 'date_facture', label: 'Date' }, { key: 'num_facture', label: 'Numéro' }, { key: 'motif', label: 'Motif' }, { key: 'montant_total', label: 'Montant', droite: true }, { key: 'statut', label: 'Statut' }] },
    rendezvous: { titre: 'Rendez-vous', colonnes: [{ key: 'date_heure', label: 'Date' }, { key: 'medecin', label: 'Médecin' }, { key: 'motif', label: 'Motif' }, { key: 'statut', label: 'Statut' }] },
    fiches: { titre: 'Fiches', colonnes: [{ key: 'dateCreation', label: 'Date' }, { key: 'numF', label: 'Numéro' }, { key: 'constantes', label: 'Constantes' }] },
};
const onglets = Object.keys(sections).filter((cle) => props.dossier[cle]);
const actif = ref(onglets[0]);
const section = computed(() => sections[actif.value]);
const identite = computed(() => [
    ['Âge', props.patient.age_texte + (props.patient.date_naissance_estimee ? ' (estimé)' : '')],
    ['Date de naissance', props.patient.date_naissance_estimee ? 'Inconnue' : date(props.patient.date_naissance)],
    ['Sexe', { F: 'Féminin', M: 'Masculin' }[props.patient.sexe]],
    ['Groupe sanguin', props.patient.groupe_sanguin],
    ['Téléphone', props.patient.tel_pat],
    ['E-mail', props.patient.email],
    ['Adresse', props.patient.adresse_pat],
    ['À prévenir', [props.patient.contact_urgence_nom, props.patient.contact_urgence_tel].filter(Boolean).join(' · ')],
    ['Prise en charge', props.patient.entreprise || props.patient.type_pat],
].filter(([, valeur]) => valeur));
</script>

<template>
    <PageModule :titre="patient.nom_pat" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('patients.index')">
        <template #actions>
            <Bouton variante="neutre" :href="route('patients.edit', patient.id)">Modifier</Bouton>
            <Bouton v-if="dossier.ordonnances" variante="neutre" :href="route('ordonnances.create', { patient: patient.id })">Prescrire</Bouton>
            <Bouton v-if="dossier.factures" :href="route('factures.create', { patient: patient.id })">Facturer</Bouton>
        </template>

        <div v-if="soignant && patient.allergies" class="flex items-start gap-3 rounded-2xl border border-danger-200 bg-danger-50 p-4 text-danger-700" role="alert">
            <AlertTriangle class="mt-0.5 h-5 w-5 flex-shrink-0" />
            <div><strong>Allergies</strong><p class="whitespace-pre-line text-sm">{{ patient.allergies }}</p></div>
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

        <Carte v-if="section">
            <div class="mb-4 flex flex-wrap gap-1 border-b border-secondary-200" role="tablist">
                <button v-for="cle in onglets" :key="cle" type="button" role="tab" :aria-selected="actif === cle" class="-mb-px border-b-2 px-3 py-2 text-sm font-medium" :class="actif === cle ? 'border-primary-600 text-primary-700' : 'border-transparent text-secondary-500 hover:text-secondary-800'" @click="actif = cle">
                    {{ sections[cle].titre }} ({{ dossier[cle].length }})
                </button>
            </div>
            <TableauSimple :key="actif" :colonnes="section.colonnes" :lignes="dossier[actif]" vide="Rien d'enregistré pour ce patient.">
                <template #dateCreation="{ ligne }">{{ date(ligne.dateCreation) }}</template>
                <template #dateSortie="{ ligne }">{{ ligne.dateSortie ? date(ligne.dateSortie) : 'Présent' }}</template>
                <template #datedes="{ ligne }">{{ date(ligne.datedes) }}</template>
                <template #created_at="{ ligne }">{{ date(ligne.created_at) }}</template>
                <template #date_facture="{ ligne }">{{ date(ligne.date_facture) }}</template>
                <template #date_heure="{ ligne }">{{ dateHeure(ligne.date_heure) }}</template>
                <template #constantes="{ ligne }">{{ ligne.poids }} kg · {{ ligne.temperature }} °C · {{ ligne.taille }} m</template>
                <template #observation="{ ligne }"><span class="whitespace-pre-line">{{ ligne.observation }}</span></template>
                <template #medicaments="{ ligne }"><span class="whitespace-pre-line">{{ ligne.medicaments }}</span></template>
                <template #lien="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('consultations.edit', ligne.id)">Ouvrir</Link></template>
                <template #num_ordonnance="{ ligne }"><a class="text-primary-600 hover:underline" :href="route('ordonnances.pdf', ligne.id)" target="_blank" rel="noopener">{{ ligne.num_ordonnance }}</a></template>
                <template #num_facture="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('factures.show', ligne.id)">{{ ligne.num_facture }}</Link></template>
                <template #type_examen="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('labo.edit', ligne.id)">{{ ligne.type_examen }}</Link></template>
                <template #resultats="{ ligne }">
                    <span v-for="r in ligne.resultats" :key="r.id" class="mr-3 inline-block" :class="{ 'font-semibold text-danger-700': r.anormal }">{{ r.parametre }} : {{ r.valeur }} {{ r.unite }}{{ r.anormal ? ' (anormal)' : '' }}</span>
                </template>
                <template #montant_total="{ ligne }">{{ montant(ligne.montant_total, ligne.devise) }}</template>
                <template #statut="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
