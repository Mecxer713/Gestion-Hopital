<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { aujourdhui, date, dateHeure } from '@/format';

const props = defineProps({ produit: Object, lots: Array, mouvements: Array });
const form = useForm({
    motif: 'Inventaire',
    comptes: Object.fromEntries(props.lots.map((l) => [l.id, l.quantite])),
    nouveau: { quantite: '', numero_lot: '', date_peremption: '' },
});
const perime = (lot) => lot.date_peremption && lot.date_peremption < aujourdhui();
const envoyer = () => form.post(route('produits.inventaire', props.produit.id), { preserveScroll: true, preserveState: false });
</script>

<template>
    <PageModule :titre="produit.designation_prod" :sous-titre="`${produit.quantite} ${produit.unite_mesure} en stock`" :retour="route('produits.index')" largeur="max-w-5xl">
        <template #actions><Imprimer type="produit" :id="produit.id" texte="Étiquette" /></template>
        <Carte titre="Lots et inventaire" aide="Corrigez les quantités comptées. Mettez 0 pour un lot perdu ou détruit.">
            <form @submit.prevent="envoyer">
                <TableauSimple :colonnes="[{ key: 'numero_lot', label: 'Lot' }, { key: 'date_peremption', label: 'Péremption' }, { key: 'quantite', label: 'En stock', droite: true }, { key: 'compte', label: 'Compté', droite: true }]" :lignes="lots" :par-page="100" vide="Aucun lot en stock.">
                    <template #numero_lot="{ ligne }">{{ ligne.numero_lot || 'Sans numéro' }}</template>
                    <template #date_peremption="{ ligne }"><span :class="{ 'font-semibold text-danger-700': perime(ligne) }">{{ date(ligne.date_peremption) || 'Non précisée' }}{{ perime(ligne) ? ' (périmé, non délivrable)' : '' }}</span></template>
                    <template #compte="{ ligne }"><input v-model="form.comptes[ligne.id]" type="number" min="0" required :aria-label="`Quantité comptée du lot ${ligne.numero_lot || ligne.id}`" class="w-28 rounded-lg border-secondary-300 text-right sm:text-sm"></template>
                </TableauSimple>
                <div class="mt-5 grid items-start gap-4 sm:grid-cols-3">
                    <Champ id="nouveau_lot" v-model="form.nouveau.numero_lot" label="Lot trouvé non enregistré" placeholder="Facultatif" :error="form.errors['nouveau.numero_lot']" />
                    <Champ id="nouveau_date" v-model="form.nouveau.date_peremption" type="date" label="Sa péremption" :error="form.errors['nouveau.date_peremption']" />
                    <Champ id="nouveau_quantite" v-model="form.nouveau.quantite" type="number" min="1" label="Sa quantité" :error="form.errors['nouveau.quantite']" />
                    <Champ id="motif" v-model="form.motif" class="sm:col-span-2" label="Motif" required :error="form.errors.motif" />
                    <div class="flex justify-end sm:pt-7"><Bouton type="submit" :disabled="form.processing">Enregistrer l'inventaire</Bouton></div>
                </div>
            </form>
        </Carte>
        <Carte titre="Derniers mouvements">
            <TableauSimple :colonnes="[{ key: 'created_at', label: 'Date' }, { key: 'type', label: 'Type' }, { key: 'lot', label: 'Lot' }, { key: 'quantite', label: 'Quantité', droite: true }, { key: 'motif', label: 'Motif' }, { key: 'user', label: 'Agent' }]" :lignes="mouvements" vide="Aucun mouvement.">
                <template #created_at="{ ligne }">{{ dateHeure(ligne.created_at) }}</template>
                <template #lot="{ ligne }">{{ ligne.lot?.numero_lot }}</template>
                <template #quantite="{ ligne }">{{ ligne.quantite > 0 ? `+${ligne.quantite}` : ligne.quantite }}</template>
                <template #user="{ ligne }">{{ ligne.user?.name }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
