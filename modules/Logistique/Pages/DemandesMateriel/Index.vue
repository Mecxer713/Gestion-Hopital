<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';
import BarreTable from '@/Components/BarreTable.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import { peutRoute } from '@/droits';
import { dateHeure } from '@/format';

const props = defineProps({ demandes: Object, services: Array, produits: Array, outils: Object });
const form = useForm({ service_id: null, note: '', lignes: [{ produit_id: null, quantite: 1 }] });
// Quantités proposées : tout ce qui est demandé, dans la limite du stock.
const servies = reactive({});
const pour = (d) => (servies[d.id] ??= Object.fromEntries(d.produits.map((p) => [p.id, Math.min(p.pivot.demandee, Number(p.quantite))])));
const servir = (d) => router.patch(route('demandes-materiel.traiter', d.id), { servies: pour(d) }, { preserveScroll: true });
const refuser = (d) => { const reponse = prompt('Pourquoi refuser cette demande ?'); if (reponse) router.patch(route('demandes-materiel.traiter', d.id), { refuser: true, reponse }, { preserveScroll: true }); };
</script>

<template>
    <PageModule titre="Demandes de consommables" sous-titre="Les services demandent, le stock sert. Chaque sortie est déduite des lots qui périment en premier.">
        <Carte v-if="peutRoute('demandes-materiel.store')" titre="Nouvelle demande">
            <p v-if="!produits.length" class="text-sm text-secondary-500">Aucun consommable dans le stock. Dans la fiche d'un produit, choisissez la nature « Consommable » ou « Réactif ».</p>
            <form v-else class="space-y-4" @submit.prevent="form.post(route('demandes-materiel.store'), { preserveScroll: true, onSuccess: () => form.reset() })">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Champ id="service_id" v-model="form.service_id" type="select" label="Pour le service" :options="[{ value: null, label: 'Non précisé' }, ...services]" :error="form.errors.service_id" />
                    <Champ id="note" v-model="form.note" label="Note" :error="form.errors.note" />
                </div>
                <div v-for="(l, i) in form.lignes" :key="i" class="grid items-end gap-3 sm:grid-cols-6">
                    <Champ :id="`produit_${i}`" v-model="l.produit_id" class="sm:col-span-4" type="select" label="Article" required :options="[{ value: null, label: 'Choisir' }, ...produits]" :error="form.errors[`lignes.${i}.produit_id`]" />
                    <Champ :id="`quantite_${i}`" v-model="l.quantite" type="number" min="1" label="Quantité" required :error="form.errors[`lignes.${i}.quantite`]" />
                    <Bouton v-if="form.lignes.length > 1" variante="neutre" @click="form.lignes.splice(i, 1)">Retirer</Bouton>
                </div>
                <div class="flex justify-between"><Bouton variante="neutre" @click="form.lignes.push({ produit_id: null, quantite: 1 })">Ajouter un article</Bouton><Bouton type="submit" :disabled="form.processing">Envoyer</Bouton></div>
            </form>
        </Carte>
        <Carte titre="Demandes">
            <InputError :message="$page.props.errors.demande || $page.props.errors.lignes" />
            <BarreTable class="mb-5" :outils="outils" />
            <p v-if="!demandes.data.length" class="text-sm text-secondary-500">Aucune demande.</p>
            <ul class="divide-y divide-secondary-100">
                <li v-for="d in demandes.data" :key="d.id" class="py-4 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p><strong>{{ d.numero }}</strong>, {{ d.service?.nom || 'sans service' }}, {{ d.user?.name }}, {{ dateHeure(d.created_at) }}<span v-if="d.note" class="block text-secondary-600">{{ d.note }}</span></p>
                        <p class="font-medium">{{ d.statut }}<template v-if="d.reponse"> : {{ d.reponse }}</template></p>
                    </div>
                    <ul class="mt-3 space-y-2">
                        <li v-for="p in d.produits" :key="p.id" class="flex flex-wrap items-center gap-3 text-secondary-700">
                            <span class="min-w-0 flex-1">{{ p.designation_prod }} : {{ p.pivot.demandee }} {{ p.unite_mesure }} demandé(s)<template v-if="d.statut !== 'En attente'">, {{ p.pivot.servie }} servi(s)</template></span>
                            <label v-if="d.statut === 'En attente' && peutRoute('demandes-materiel.traiter')" class="flex items-center gap-2">Servir <input v-model.number="pour(d)[p.id]" type="number" min="0" :max="p.pivot.demandee" class="w-24 rounded-lg border-secondary-300 text-sm"></label>
                        </li>
                    </ul>
                    <div v-if="d.statut === 'En attente' && peutRoute('demandes-materiel.traiter')" class="mt-3 flex justify-end gap-3"><Bouton variante="neutre" @click="refuser(d)">Refuser</Bouton><Bouton @click="servir(d)">Servir</Bouton></div>
                </li>
            </ul>
            <Pagination :page="demandes" />
        </Carte>
    </PageModule>
</template>
