<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import FormulaireEquipement from '@modules/Logistique/Components/FormulaireEquipement.vue';
import { peutRoute } from '@/droits';
import { aujourdhui, date } from '@/format';

const props = defineProps({ equipement: Object, maintenances: Array, services: Array, categories: Array, statuts: Array });
const e = props.equipement;
const form = useForm(Object.fromEntries(['code', 'nom', 'categorie', 'service_id', 'marque', 'modele', 'numero_serie', 'acquis_le', 'garantie_fin', 'entretien_mois', 'statut'].map((c) => [c, e[c] ?? (c === 'service_id' ? null : '')])));
const panne = useForm({ type: 'Panne', description: '', prevue_le: '' });
const cloture = useForm({ faite_le: aujourdhui(), intervenant: '', resultat: '', cout: '' });
const aClore = ref(null);
const supprimer = () => confirm(`Retirer « ${e.nom} » de l'inventaire ?`) && router.delete(route('equipements.destroy', e.id));
const options = (f, apres) => ({ preserveScroll: true, onSuccess: () => { f.reset(); apres?.(); } });
</script>

<template>
    <PageModule :titre="equipement.nom" :sous-titre="`${equipement.code}, ${equipement.statut.toLowerCase()}`" :retour="route('equipements.index')" largeur="max-w-5xl">
        <template #actions><Imprimer type="equipement" :id="equipement.id" texte="Étiquette" /><Bouton v-if="peutRoute('equipements.destroy')" variante="danger" @click="supprimer">Retirer</Bouton></template>
        <Carte v-if="peutRoute('maintenances.store')" titre="Signaler une panne ou planifier un entretien">
            <form class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="panne.post(route('maintenances.store', e.id), options(panne))">
                <Champ id="type" v-model="panne.type" type="select" label="Type" :options="['Panne', 'Entretien']" />
                <Champ id="description" v-model="panne.description" class="sm:col-span-2" label="Description" required :error="panne.errors.description" />
                <Champ v-if="panne.type === 'Entretien'" id="prevue_le" v-model="panne.prevue_le" type="date" label="Prévu le" required :error="panne.errors.prevue_le" />
                <div class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="panne.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Maintenance">
            <TableauSimple :colonnes="[{ key: 'prevue_le', label: 'Prévue' }, { key: 'type', label: 'Type' }, { key: 'description', label: 'Description' }, { key: 'resultat', label: 'Résultat' }, { key: 'cout', label: 'Coût', droite: true }, { key: 'actions', label: '', droite: true }]" :lignes="maintenances" vide="Aucune maintenance.">
                <template #prevue_le="{ ligne }">{{ date(ligne.prevue_le) }}</template>
                <template #description="{ ligne }">{{ ligne.description }}<span v-if="ligne.user" class="block text-xs text-secondary-500">par {{ ligne.user.name }}</span></template>
                <template #resultat="{ ligne }"><template v-if="ligne.faite_le">Fait le {{ date(ligne.faite_le) }} par {{ ligne.intervenant }} : {{ ligne.resultat }}</template><span v-else class="text-warning-700">À faire</span></template>
                <template #actions="{ ligne }"><Bouton v-if="!ligne.faite_le && peutRoute('maintenances.clore')" variante="neutre" @click="aClore = ligne">Clore</Bouton></template>
            </TableauSimple>
            <form v-if="aClore" class="mt-5 grid items-start gap-4 rounded-xl bg-secondary-50 p-4 sm:grid-cols-4" @submit.prevent="cloture.patch(route('maintenances.clore', aClore.id), options(cloture, () => (aClore = null)))">
                <p class="text-sm font-medium text-secondary-900 sm:col-span-4">{{ aClore.type }} : {{ aClore.description }}</p>
                <Champ id="faite_le" v-model="cloture.faite_le" type="date" label="Fait le" required :error="cloture.errors.faite_le" />
                <Champ id="intervenant" v-model="cloture.intervenant" label="Intervenant" required :error="cloture.errors.intervenant" />
                <Champ id="resultat" v-model="cloture.resultat" label="Travail fait" required :error="cloture.errors.resultat" />
                <Champ id="cout" v-model="cloture.cout" type="number" min="0" step="0.01" label="Coût" :error="cloture.errors.cout" />
                <div class="flex justify-end gap-3 sm:col-span-4"><Bouton variante="neutre" @click="aClore = null">Annuler</Bouton><Bouton type="submit" :disabled="cloture.processing">Clore</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Fiche">
            <form @submit.prevent="form.put(route('equipements.update', e.id), { preserveScroll: true })">
                <fieldset class="grid items-start gap-4 sm:grid-cols-4" :disabled="!peutRoute('equipements.update')">
                    <FormulaireEquipement v-bind="{ form, services, categories, statuts }" />
                    <div v-if="peutRoute('equipements.update')" class="flex justify-end sm:col-span-4"><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
                </fieldset>
            </form>
        </Carte>
    </PageModule>
</template>
