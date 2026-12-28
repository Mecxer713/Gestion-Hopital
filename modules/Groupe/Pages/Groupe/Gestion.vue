<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ groupes: Array, hopitaux: Array });
const nouveau = useForm({ nom: '' });
const ouvert = ref(null);
const form = useForm({ nom: '', hopitaux: [], directeurs: '' });
const modifier = (g) => {
    form.clearErrors();
    Object.assign(form, { nom: g.nom, hopitaux: g.hopitaux.map((h) => h.id), directeurs: g.directeurs.map((d) => d.email).join(', ') });
    ouvert.value = g.id;
};
const supprimer = (g) => {
    if (confirm(`Supprimer le groupe ${g.nom} ? Les hôpitaux gardent toutes leurs données.`)) router.delete(route('platform.groupes.destroy', g.id));
};
const autreGroupe = (h, g) => (h.groupe_id && h.groupe_id !== g.id ? props.groupes.find((x) => x.id === h.groupe_id)?.nom : null);
</script>

<template>
    <PageModule titre="Groupes d'hôpitaux" sous-titre="Un directeur de groupe voit les totaux de ses hôpitaux, jamais leurs dossiers." largeur="max-w-5xl">
        <Carte><form class="flex items-end gap-4" @submit.prevent="nouveau.post(route('platform.groupes.store'), { onSuccess: () => nouveau.reset() })"><Champ id="nom" v-model="nouveau.nom" class="grow" label="Nouveau groupe" required :error="nouveau.errors.nom" /><Bouton type="submit" :disabled="nouveau.processing">Créer</Bouton></form></Carte>
        <Carte v-for="g in groupes" :key="g.id" :titre="g.nom">
            <template #actions><Bouton variante="neutre" :href="route('platform.groupes.show', g.id)">Voir les chiffres</Bouton><Bouton v-if="ouvert !== g.id" variante="neutre" @click="modifier(g)">Modifier</Bouton></template>
            <form v-if="ouvert === g.id" class="space-y-5" @submit.prevent="form.put(route('platform.groupes.update', g.id), { preserveScroll: true, onSuccess: () => { ouvert = null; } })">
                <Champ :id="`nom${g.id}`" v-model="form.nom" label="Nom" required :error="form.errors.nom" />
                <fieldset><legend class="text-sm font-medium text-secondary-700">Hôpitaux</legend><div class="mt-2 grid gap-2 sm:grid-cols-2"><label v-for="h in hopitaux" :key="h.id" class="flex items-center gap-2 text-sm"><input v-model="form.hopitaux" type="checkbox" :value="h.id" class="rounded border-secondary-300 text-primary-600"> {{ h.nom_firme }}<span v-if="autreGroupe(h, g)" class="text-xs text-amber-700">(quitterait {{ autreGroupe(h, g) }})</span></label></div></fieldset>
                <Champ :id="`dir${g.id}`" v-model="form.directeurs" type="textarea" label="Directeurs du groupe" aide="Adresses e-mail de comptes existants, séparées par des virgules. Leur rôle dans leur hôpital ne change pas." :error="form.errors.directeurs" />
                <div class="flex justify-between"><Bouton variante="danger" @click="supprimer(g)">Supprimer</Bouton><span class="flex gap-3"><Bouton variante="neutre" @click="ouvert = null">Annuler</Bouton><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></span></div>
            </form>
            <dl v-else class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-secondary-500">Hôpitaux</dt><dd>{{ g.hopitaux.map((h) => h.nom_firme).join(', ') || 'Aucun' }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Directeurs</dt><dd>{{ g.directeurs.map((d) => d.name).join(', ') || 'Aucun' }}</dd></div>
            </dl>
        </Carte>
    </PageModule>
</template>
