<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { peutRoute } from '@/droits';
import { Trash2 } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';

const props = defineProps({ modeles: Object, types: Array, outils: Object });
const parametre = (p = {}) => ({ parametre: p.parametre || '', unite: p.unite || '', valeur_min: p.valeur_min ?? '', valeur_max: p.valeur_max ?? '', valeur_reference: p.valeur_reference || '' });
const vide = () => ({ nom: '', type_examen: props.types[0], parametres: [parametre()] });
const enCours = ref(null);
const form = useForm(vide());

const modifier = (m) => {
    enCours.value = m;
    form.clearErrors();
    Object.assign(form, { nom: m.nom, type_examen: m.type_examen, parametres: m.parametres.map(parametre) });
    window.scrollTo({ top: 0, behavior: 'smooth' });
};
const fermer = () => {
    enCours.value = null;
    form.clearErrors();
    Object.assign(form, vide());
};
const envoyer = () => {
    const options = { preserveScroll: true, onSuccess: fermer };
    enCours.value ? form.put(route('modeles-examen.update', enCours.value.id), options) : form.post(route('modeles-examen.store'), options);
};
const supprimer = (m) => {
    if (confirm(`Supprimer le modèle « ${m.nom} » ? Les examens déjà saisis ne changent pas.`)) router.delete(route('modeles-examen.destroy', m.id), { preserveScroll: true });
};
const erreur = (i, champ) => form.errors[`parametres.${i}.${champ}`];
</script>

<template>
    <PageModule titre="Modèles d'examens" sous-titre="Les paramètres et valeurs de référence proposés à la saisie des résultats." :retour="route('labo.index')">
        <Carte :titre="enCours ? `Modifier « ${enCours.nom} »` : 'Nouveau modèle'" aide="Les valeurs de référence sont celles de votre laboratoire : elles doivent être validées par son responsable.">
            <form @submit.prevent="envoyer">
                <div class="mb-5 grid gap-4 sm:grid-cols-2">
                    <Champ id="nom" v-model="form.nom" label="Nom" required placeholder="Ex. : Numération sanguine" :error="form.errors.nom" />
                    <Champ id="type_examen" v-model="form.type_examen" type="select" label="Type" :options="types" :error="form.errors.type_examen" />
                </div>
                <div v-for="(p, i) in form.parametres" :key="i" class="mb-3 grid items-start gap-3 sm:grid-cols-12">
                    <Champ :id="`parametre-${i}`" v-model="p.parametre" class="sm:col-span-4" label="Paramètre" required :error="erreur(i, 'parametre')" />
                    <Champ :id="`unite-${i}`" v-model="p.unite" class="sm:col-span-2" label="Unité" :error="erreur(i, 'unite')" />
                    <Champ :id="`min-${i}`" v-model="p.valeur_min" type="number" step="any" label="Min" :error="erreur(i, 'valeur_min')" />
                    <Champ :id="`max-${i}`" v-model="p.valeur_max" type="number" step="any" label="Max" :error="erreur(i, 'valeur_max')" />
                    <Champ :id="`reference-${i}`" v-model="p.valeur_reference" class="sm:col-span-3" label="Référence en texte" placeholder="Ex. : Négatif" :error="erreur(i, 'valeur_reference')" />
                    <button type="button" class="mt-7 inline-flex h-11 items-center justify-center rounded-xl text-danger-600 hover:bg-danger-50 disabled:opacity-30" :disabled="form.parametres.length === 1" :aria-label="`Retirer le paramètre ${i + 1}`" @click="form.parametres.splice(i, 1)"><Trash2 class="h-5 w-5" /></button>
                </div>
                <InputError :message="form.errors.parametres" />
                <div class="flex flex-wrap justify-between gap-3">
                    <Bouton variante="neutre" @click="form.parametres.push(parametre())">Ajouter un paramètre</Bouton>
                    <div class="flex gap-2">
                        <Bouton v-if="enCours" variante="neutre" @click="fermer">Annuler</Bouton>
                        <Bouton type="submit" :disabled="form.processing">{{ enCours ? 'Enregistrer' : 'Ajouter le modèle' }}</Bouton>
                    </div>
                </div>
            </form>
        </Carte>
        <Carte>
            <TableauSimple :colonnes="[{ key: 'nom', label: 'Modèle' }, { key: 'type_examen', label: 'Type' }, { key: 'parametres', label: 'Paramètres' }, { key: 'actions', label: '', droite: true }]" :page="modeles" :outils="outils" vide="Aucun modèle pour le moment.">
                <template #parametres="{ ligne }">{{ ligne.parametres.map((p) => p.parametre).join(', ') }}</template>
                <template #actions="{ ligne }">
                    <BoutonLigne v-if="peutRoute('modeles-examen.update')" action="modifier" @click="modifier(ligne)" />
                    <BoutonLigne v-if="peutRoute('modeles-examen.destroy')" action="supprimer" @click="supprimer(ligne)" />
                </template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
