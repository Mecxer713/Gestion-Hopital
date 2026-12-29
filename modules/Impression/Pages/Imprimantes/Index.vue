<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { dateHeure } from '@/format';

const props = defineProps({ imprimantes: Array, postes: Array, affectations: Array, objets: Array, modes: Object, services: Array, reseau: Boolean, journal: Array });
const vide = { nom: '', mode: 'navigateur', adresse: '', port: 9100, resolution: 203, emplacement: '', actif: true };
const imprimante = useForm({ ...vide });
const enCours = ref(null);
const modifier = (i) => { enCours.value = i?.id ?? null; Object.assign(imprimante, i ? Object.fromEntries(Object.keys(vide).map((k) => [k, i[k] ?? ''])) : vide); imprimante.clearErrors(); };
const enregistrer = () => { const o = { preserveScroll: true, onSuccess: () => modifier(null) }; enCours.value ? imprimante.put(route('imprimantes.update', enCours.value), o) : imprimante.post(route('imprimantes.store'), o); };
const poste = useForm({ nom: '', service_id: null });
const regles = useForm({ affectations: props.affectations.map((a) => ({ imprimante_id: a.imprimante_id, poste_id: a.poste_id, pour: a.objet || (a.module ? `module:${a.module}` : null) })) });
// Une seule liste : tout, un module entier, ou un document précis.
const cibles = computed(() => [{ value: null, label: 'Toutes les impressions' }, ...[...new Set(props.objets.map((o) => o.module))].flatMap((m) => [{ value: `module:${m}`, label: `Module ${m}, tout` }, ...props.objets.filter((o) => o.module === m).map((o) => ({ value: o.cle, label: `Module ${m}, ${o.titre}` }))])]);
const envoyer = () => regles.transform((d) => ({ affectations: d.affectations.map((a) => ({ imprimante_id: a.imprimante_id, poste_id: a.poste_id, module: a.pour?.startsWith('module:') ? a.pour.slice(7) : null, objet: a.pour && !a.pour.startsWith('module:') ? a.pour : null })) })).put(route('imprimantes.affecter'), { preserveScroll: true });
const supprimer = (nom, url) => confirm(`Retirer « ${nom} » et ses affectations ?`) && router.delete(url, { preserveScroll: true, preserveState: false });
const titre = (cle) => props.objets.find((o) => o.cle === cle)?.titre || cle;
</script>

<template>
    <PageModule titre="Imprimantes et postes" sous-titre="Choisissez quelle imprimante sert à quoi, par poste de travail, par module ou par document.">
        <template #actions><Bouton variante="neutre" :href="route('etiquettes.index')">Étiquettes</Bouton><Bouton variante="neutre" :href="route('postes.choisir')">Mon poste</Bouton></template>
        <Carte titre="Imprimantes" :aide="reseau ? 'L\'envoi direct aux imprimantes du réseau est activé.' : 'L\'envoi direct aux imprimantes du réseau est arrêté sur ce serveur : la fenêtre d\'impression du navigateur s\'ouvre, avec le nom de l\'imprimante à choisir.'">
            <TableauSimple :colonnes="[{ key: 'nom', label: 'Imprimante' }, { key: 'mode', label: 'Mode' }, { key: 'adresse', label: 'Adresse' }, { key: 'actif', label: 'État' }, { key: 'actions', label: '', droite: true }]" :lignes="imprimantes" vide="Aucune imprimante.">
                <template #nom="{ ligne }">{{ ligne.nom }}<span class="block text-xs text-secondary-500">{{ ligne.emplacement }}</span></template>
                <template #mode="{ ligne }">{{ modes[ligne.mode] }}</template>
                <template #adresse="{ ligne }">{{ ligne.adresse ? `${ligne.adresse}:${ligne.port}` : '' }}</template>
                <template #actif="{ ligne }">{{ ligne.actif ? 'En service' : 'Arrêtée' }}</template>
                <template #actions="{ ligne }"><span class="inline-flex gap-2"><template v-if="peutRoute('imprimantes.update')"><Bouton v-if="reseau && ligne.mode !== 'navigateur'" variante="neutre" @click="router.post(route('imprimantes.essai', ligne.id), {}, { preserveScroll: true })">Essai</Bouton><BoutonLigne action="modifier" @click="modifier(ligne)" /></template><BoutonLigne v-if="peutRoute('imprimantes.destroy')" action="supprimer" titre="Retirer" @click="supprimer(ligne.nom, route('imprimantes.destroy', ligne.id))" /></span></template>
            </TableauSimple>
            <p v-if="$page.props.errors.imprimante" class="mt-3 text-sm text-danger-600">{{ $page.props.errors.imprimante }}</p>
            <form v-if="peutRoute(enCours ? 'imprimantes.update' : 'imprimantes.store')" class="mt-5 grid items-start gap-4 border-t border-secondary-100 pt-5 sm:grid-cols-4" @submit.prevent="enregistrer">
                <Champ id="nom" v-model="imprimante.nom" :label="enCours ? 'Nom' : 'Nouvelle imprimante'" required :error="imprimante.errors.nom" />
                <Champ id="mode" v-model="imprimante.mode" type="select" label="Mode" :options="Object.entries(modes).map(([value, label]) => ({ value, label }))" :error="imprimante.errors.mode" />
                <Champ id="emplacement" v-model="imprimante.emplacement" label="Emplacement" :error="imprimante.errors.emplacement" />
                <Champ id="etat" v-model="imprimante.actif" type="select" label="État" :options="[{ value: true, label: 'En service' }, { value: false, label: 'Arrêtée' }]" />
                <template v-if="imprimante.mode !== 'navigateur'">
                    <Champ id="adresse" v-model="imprimante.adresse" label="Adresse sur le réseau" placeholder="192.168.1.50" required :error="imprimante.errors.adresse" />
                    <Champ id="port" v-model="imprimante.port" type="number" min="9100" max="9109" label="Port" required :error="imprimante.errors.port" />
                    <Champ id="resolution" v-model="imprimante.resolution" type="select" label="Résolution (points par pouce)" :options="[203, 300, 600]" :error="imprimante.errors.resolution" />
                </template>
                <div class="flex justify-end gap-3 sm:col-span-4"><Bouton v-if="enCours" variante="neutre" @click="modifier(null)">Annuler</Bouton><Bouton type="submit" :disabled="imprimante.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Postes de travail" aide="Un poste est un ordinateur : accueil, caisse, laboratoire. Sur chacun, ouvrez « Mon poste » une fois.">
            <ul v-if="postes.length" class="mb-5 flex flex-wrap gap-3 text-sm"><li v-for="p in postes" :key="p.id" class="flex items-center gap-3 rounded-xl border border-secondary-200 px-3 py-2">{{ p.nom }}<span v-if="p.service" class="text-secondary-500">{{ p.service.nom }}</span><button v-if="peutRoute('postes.destroy')" type="button" class="text-danger-600 hover:underline" @click="supprimer(p.nom, route('postes.destroy', p.id))">Retirer</button></li></ul>
            <form v-if="peutRoute('postes.store')" class="flex flex-wrap items-start gap-4" @submit.prevent="poste.post(route('postes.store'), { preserveScroll: true, onSuccess: () => poste.reset() })">
                <Champ id="nom_poste" v-model="poste.nom" label="Nouveau poste" placeholder="Accueil 1" required :error="poste.errors.nom" />
                <Champ id="service_id" v-model="poste.service_id" type="select" label="Service" :options="[{ value: null, label: 'Aucun' }, ...services]" :error="poste.errors.service_id" />
                <Bouton class="mt-7" type="submit" :disabled="poste.processing">Ajouter</Bouton>
            </form>
        </Carte>
        <Carte titre="Quelle imprimante sert à quoi" aide="La règle la plus précise gagne : le poste d'abord, puis le document, puis le module.">
            <form @submit.prevent="envoyer">
                <fieldset :disabled="!peutRoute('imprimantes.affecter')" class="space-y-3">
                    <div v-for="(a, i) in regles.affectations" :key="i" class="grid items-end gap-3 sm:grid-cols-10">
                        <Champ :id="`poste_${i}`" v-model="a.poste_id" class="sm:col-span-3" type="select" label="Depuis" :options="[{ value: null, label: 'Tous les postes' }, ...postes.map((p) => ({ value: p.id, label: p.nom }))]" />
                        <Champ :id="`pour_${i}`" v-model="a.pour" class="sm:col-span-3" type="select" label="Pour" :options="cibles" />
                        <Champ :id="`imprimante_${i}`" v-model="a.imprimante_id" class="sm:col-span-3" type="select" label="Imprimante" required :options="[{ value: null, label: 'Choisir' }, ...imprimantes.map((p) => ({ value: p.id, label: p.nom }))]" :error="regles.errors[`affectations.${i}.imprimante_id`]" />
                        <Bouton variante="neutre" @click="regles.affectations.splice(i, 1)">Retirer</Bouton>
                    </div>
                    <p v-if="!regles.affectations.length" class="text-sm text-secondary-500">Aucune règle.</p>
                    <div class="flex flex-wrap justify-between gap-3 pt-2"><Bouton variante="neutre" @click="regles.affectations.push({ imprimante_id: null, poste_id: null, pour: null })">Ajouter une règle</Bouton><Bouton type="submit" :disabled="regles.processing">Enregistrer les règles</Bouton></div>
                </fieldset>
            </form>
        </Carte>
        <Carte titre="Dernières impressions">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Date' }, { key: 'objet', label: 'Document' }, { key: 'copies', label: 'Copies', droite: true }, { key: 'imprimante', label: 'Imprimante' }, { key: 'user', label: 'Par' }, { key: 'statut', label: 'État' }]" :lignes="journal" vide="Aucune impression.">
                <template #created_at="{ ligne }">{{ dateHeure(ligne.created_at) }}</template><template #objet="{ ligne }">{{ titre(ligne.objet) }}</template><template #imprimante="{ ligne }">{{ ligne.imprimante?.nom }}</template><template #user="{ ligne }">{{ ligne.user?.name }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
