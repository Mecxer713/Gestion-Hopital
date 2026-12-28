<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { montant } from '@/format';

const props = defineProps({ tarifs: Array, categories: Array, devises: Array, groupes: Object, programmes: Array, declencheurs: Object });
const vide = () => ({ libelle: '', categorie: 'Consultation', prix: '', devise: props.devises[0], actif: true, groupe_taxe: null, programme_id: null, declencheur: null });
const enCours = ref(null);
const form = useForm(vide());

const modifier = (t) => {
    enCours.value = t;
    form.clearErrors();
    Object.assign(form, { libelle: t.libelle, categorie: t.categorie, prix: Number(t.prix), devise: t.devise, actif: t.actif, groupe_taxe: t.groupe_taxe, programme_id: t.programme_id, declencheur: t.declencheur });
    window.scrollTo({ top: 0, behavior: 'smooth' });
};
const fermer = () => {
    enCours.value = null;
    form.clearErrors();
    Object.assign(form, vide());
};
const envoyer = () => {
    const options = { preserveScroll: true, onSuccess: fermer };
    enCours.value ? form.put(route('tarifs.update', enCours.value.id), options) : form.post(route('tarifs.store'), options);
};
const supprimer = (t) => {
    if (confirm(`Supprimer le tarif « ${t.libelle} » ? Les anciennes factures ne changent pas.`)) router.delete(route('tarifs.destroy', t.id), { preserveScroll: true });
};
const colonnes = [
    { key: 'libelle', label: 'Prestation' }, { key: 'categorie', label: 'Service' },
    { key: 'declencheur', label: 'Automatique pour' }, { key: 'prix', label: 'Prix', droite: true }, { key: 'actif', label: 'État' }, { key: 'actions', label: '', droite: true },
];
</script>

<template>
    <PageModule titre="Tarifs" sous-titre="Les prix proposés lors de la facturation.">
        <Carte v-if="peutRoute('tarifs.store')" :titre="enCours ? `Modifier « ${enCours.libelle} »` : 'Ajouter un tarif'">
            <form class="grid items-start gap-4 sm:grid-cols-6" @submit.prevent="envoyer">
                <Champ id="libelle" v-model="form.libelle" class="sm:col-span-2" label="Prestation" required placeholder="Ex. : Consultation générale" :error="form.errors.libelle" />
                <Champ id="categorie" v-model="form.categorie" type="select" label="Service" :options="categories" :error="form.errors.categorie" />
                <Champ id="prix" v-model="form.prix" type="number" min="0.01" step="0.01" label="Prix" required :error="form.errors.prix" />
                <Champ id="devise" v-model="form.devise" type="select" label="Devise" :options="devises" :error="form.errors.devise" />
                <Champ id="actif" v-model="form.actif" type="select" label="État" :options="[{ value: true, label: 'Actif' }, { value: false, label: 'Désactivé' }]" />
                <Champ v-if="Object.keys(groupes).length > 1" id="groupe_taxe" v-model="form.groupe_taxe" class="sm:col-span-3" type="select" label="Groupe de taxe" :options="[{ value: null, label: 'Groupe habituel' }, ...Object.entries(groupes).map(([code, taux]) => ({ value: code, label: `${code} (${taux} %)` }))]" :error="form.errors.groupe_taxe" />
                <Champ v-if="programmes.length" id="programme_id" v-model="form.programme_id" class="sm:col-span-3" type="select" label="Prise en charge entière par" aide="Pour une prestation gratuite pour le patient." :options="[{ value: null, label: 'Aucun programme' }, ...programmes.map((p) => ({ value: p.id, label: p.nom_entrep }))]" :error="form.errors.programme_id" />
                <Champ id="declencheur" v-model="form.declencheur" class="sm:col-span-6" type="select" label="Facturé automatiquement pour" aide="Quand cet acte est fait dans un service, il s'ajoute de lui-même au compte du patient à ce prix." :options="[{ value: null, label: 'Rien, choisi à la main' }, ...Object.entries(declencheurs).map(([value, label]) => ({ value, label }))]" :error="form.errors.declencheur" />
                <div class="flex justify-end gap-2 sm:col-span-6">
                    <Bouton v-if="enCours" variante="neutre" @click="fermer">Annuler</Bouton>
                    <Bouton type="submit" :disabled="form.processing">{{ enCours ? 'Enregistrer' : 'Ajouter' }}</Bouton>
                </div>
            </form>
        </Carte>
        <Carte>
            <TableauSimple :colonnes="colonnes" :lignes="tarifs" vide="Aucun tarif. Ajoutez le premier ci-dessus.">
                <template #prix="{ ligne }">{{ montant(ligne.prix, ligne.devise) }}</template>
                <template #declencheur="{ ligne }">{{ declencheurs[ligne.declencheur] }}</template>
                <template #actif="{ ligne }">{{ ligne.actif ? 'Actif' : 'Désactivé' }}</template>
                <template #actions="{ ligne }">
                    <button v-if="peutRoute('tarifs.update')" type="button" class="mr-4 text-primary-600 hover:underline" @click="modifier(ligne)">Modifier</button>
                    <button v-if="peutRoute('tarifs.destroy')" type="button" class="text-danger-600 hover:underline" @click="supprimer(ligne)">Supprimer</button>
                </template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
