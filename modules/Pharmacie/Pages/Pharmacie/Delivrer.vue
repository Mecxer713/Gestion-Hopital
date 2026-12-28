<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { AlertTriangle } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import { date, montant } from '@/format';

const props = defineProps({ ordonnance: Object, allergies: String, lignes: Array, produits: Array, devise: String });
const produit = (id) => props.produits.find((p) => p.id === id);
const stock = (id) => Number(produit(id)?.disponible) || 0;

const form = useForm({
    allergie_confirmee: false,
    lignes: props.lignes.map((l) => ({ id: l.id, produit_id: l.produit_id, quantite: Math.min(l.quantite - l.quantite_delivree, stock(l.produit_id)) })),
});
// Seules les lignes avec un produit et une quantité partent au serveur.
const retenues = computed(() => form.lignes.filter((l) => l.produit_id && l.quantite > 0));
const total = computed(() => retenues.value.reduce((s, l) => s + l.quantite * Number(produit(l.produit_id).prix_unitaire), 0));
const envoyer = (confirmee) => form
    .transform(() => ({ allergie_confirmee: confirmee, lignes: retenues.value }))
    .post(route('delivrances.store', props.ordonnance.id), { preserveScroll: true });
const options = [{ value: null, label: 'Ne pas délivrer' }, ...props.produits.map((p) => ({ value: p.id, label: `${p.designation_prod} (${Number(p.disponible) || 0} en stock)` }))];
</script>

<template>
    <PageModule :titre="`Délivrer ${ordonnance.num_ordonnance}`" :sous-titre="`${ordonnance.nom_malade}, ${ordonnance.age} ans · ${ordonnance.nom_medecin} · ${date(ordonnance.datedes)}`" :retour="route('delivrances.index')" largeur="max-w-4xl">
        <p v-if="allergies" class="flex items-start gap-2 rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm text-danger-700" role="alert"><AlertTriangle class="h-5 w-5 flex-shrink-0" /><span><strong>Allergies :</strong> {{ allergies }}</span></p>
        <form class="space-y-6" @submit.prevent="envoyer(false)">
            <Carte>
                <div v-for="(ligne, i) in lignes" :key="ligne.id" class="mb-5 grid gap-3 border-b border-secondary-100 pb-5 sm:grid-cols-4">
                    <div class="sm:col-span-4">
                        <p class="font-semibold text-secondary-900">{{ ligne.medicament }}</p>
                        <p class="text-sm text-secondary-600">{{ [ligne.dose, ligne.frequence, ligne.duree, ligne.instructions].filter(Boolean).join(' · ') }}</p>
                        <p class="text-sm text-secondary-500">Prescrit : {{ ligne.quantite }}, déjà délivré : {{ ligne.quantite_delivree }}</p>
                    </div>
                    <Champ :id="`produit-${i}`" v-model="form.lignes[i].produit_id" class="sm:col-span-3" type="select" label="Produit remis" :options="options" />
                    <Champ :id="`quantite-${i}`" v-model="form.lignes[i].quantite" type="number" min="0" :max="Math.min(ligne.quantite - ligne.quantite_delivree, stock(form.lignes[i].produit_id))" label="Quantité" :disabled="!form.lignes[i].produit_id" />
                </div>
                <p v-if="!lignes.length" class="text-sm text-secondary-500">Tout est déjà délivré.</p>
                <InputError :message="form.errors.lignes" />
                <p class="text-right text-lg font-bold text-secondary-900">Facture : {{ montant(total, devise) }}</p>
            </Carte>
            <div v-if="form.errors.allergie" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-danger-700" role="alert">
                <p class="font-semibold">{{ form.errors.allergie }}</p>
                <p class="mt-1 text-sm">Vérifiez avec le prescripteur avant de continuer.</p>
                <Bouton class="mt-3" variante="danger" :disabled="form.processing" @click="envoyer(true)">Vérifié, délivrer quand même</Bouton>
            </div>
            <div class="flex justify-end gap-3">
                <Bouton variante="neutre" :href="route('delivrances.index')">Annuler</Bouton>
                <Bouton type="submit" :disabled="form.processing || !retenues.length">Sortir du stock</Bouton>
            </div>
        </form>
    </PageModule>
</template>
