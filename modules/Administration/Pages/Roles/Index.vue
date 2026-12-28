<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';

const props = defineProps({ roles: Array });
const colonnes = [{ key: 'nom', label: 'Rôle' }, { key: 'description', label: 'Pour qui' }, { key: 'personnes', label: 'Personnes', droite: true }, { key: 'droits', label: 'Droits', droite: true }, { key: 'actions', label: '', droite: true }];
const form = useForm({ libelle: '', description: '', modele_id: null });
const retirer = (r) => confirm(`Supprimer le rôle ${r.nom} ?`) && router.delete(route('roles.destroy', r.id), { preserveScroll: true });
</script>

<template>
    <PageModule titre="Rôles et droits" sous-titre="Chaque rôle est réglable action par action. Vos réglages ne concernent que votre hôpital.">
        <template #actions><Bouton variante="neutre" :href="route('platform.users.index')">Attribuer les rôles</Bouton></template>
        <Carte>
            <TableauSimple :colonnes="colonnes" :lignes="roles">
                <template #nom="{ ligne }"><span class="font-medium">{{ ligne.nom }}</span><span v-if="ligne.cree || ligne.regle" class="ml-2 rounded-full bg-primary-50 px-2 py-0.5 text-xs text-primary-700">{{ ligne.cree ? 'Créé par vous' : 'Réglé par vous' }}</span></template>
                <template #actions="{ ligne }">
                    <Bouton variante="neutre" :href="route('roles.show', ligne.id)">{{ peutRoute('roles.update') ? 'Régler les droits' : 'Voir les droits' }}</Bouton>
                    <button v-if="ligne.cree && peutRoute('roles.destroy')" type="button" class="ml-3 font-medium text-danger-600 hover:underline" @click="retirer(ligne)">Supprimer</button>
                </template>
            </TableauSimple>
        </Carte>
        <Carte v-if="peutRoute('roles.store')" titre="Nouveau rôle" aide="Partez d'un rôle proche, puis ajustez ses droits.">
            <form class="grid items-start gap-4 sm:grid-cols-3" @submit.prevent="form.post(route('roles.store'))">
                <Champ id="libelle" v-model="form.libelle" label="Nom" placeholder="Major de pédiatrie" required :error="form.errors.libelle" />
                <Champ id="modele_id" v-model="form.modele_id" type="select" label="Copier les droits de" :options="[{ value: null, label: 'Aucun droit au départ' }, ...props.roles.map((r) => ({ value: r.id, label: r.nom }))]" :error="form.errors.modele_id" />
                <Champ id="description" v-model="form.description" label="Pour qui" placeholder="Facultatif" :error="form.errors.description" />
                <div class="flex justify-end sm:col-span-3"><Bouton type="submit" :disabled="form.processing">Créer</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
