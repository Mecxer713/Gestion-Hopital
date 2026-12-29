<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peutRoute } from '@/droits';
import { dateHeure, montant } from '@/format';

const props = defineProps({ patient: Object, comptes: Array, actes: Array, provisoire: Array, payeurs: Array, devises: Array });
const attente = computed(() => props.actes.filter((a) => a.statut === 'À facturer'));
const passes = computed(() => props.actes.filter((a) => a.statut !== 'À facturer'));
const form = useForm({ actes: [] });
watch(attente, (liste) => { form.actes = liste.filter((a) => a.prix !== null).map((a) => a.id); }, { immediate: true });

const total = computed(() => {
    const sommes = {};
    attente.value.filter((a) => form.actes.includes(a.id)).forEach((a) => { sommes[a.devise] = (sommes[a.devise] || 0) + a.quantite * a.prix; });
    return Object.entries(sommes);
});
// Aperçu ; la facture refait le calcul avec les programmes de gratuité.
const taux = computed(() => Math.min(100, props.payeurs.reduce((s, p) => s + p.taux, 0)));

const enCours = ref(null);
const prix = useForm({ prix: '', devise: props.devises[0], quantite: 1 });
const corriger = (a) => { enCours.value = a.id; Object.assign(prix, { prix: a.prix ?? '', devise: a.devise || props.devises[0], quantite: a.quantite }); prix.clearErrors(); };
const retirer = (a) => {
    const motif = prompt(`Ne pas facturer « ${a.libelle} ». Motif :`);
    if (motif) router.patch(route('comptes.actes.retirer', a.id), { motif }, { preserveScroll: true });
};
const colonnes = [{ key: 'choix', label: '' }, { key: 'realise_le', label: 'Date' }, { key: 'libelle', label: 'Acte' }, { key: 'categorie', label: 'Service' }, { key: 'prix', label: 'Prix', droite: true }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule :titre="`Compte de ${patient.nom_pat}`" :sous-titre="`Dossier ${patient.num_dossier}`" :retour="route('comptes.index')">
        <Carte titre="Actes à facturer" aide="Chaque acte garde le prix du jour où il a été fait.">
            <TableauSimple :colonnes="colonnes" :lignes="attente" :par-page="50" vide="Aucun acte en attente.">
                <template #choix="{ ligne }"><input v-model="form.actes" type="checkbox" :value="ligne.id" :disabled="ligne.prix === null" class="rounded border-secondary-300" :aria-label="`Facturer ${ligne.libelle}`"></template>
                <template #realise_le="{ ligne }">{{ dateHeure(ligne.realise_le) }}</template>
                <template #libelle="{ ligne }">{{ ligne.libelle }}<span v-if="ligne.quantite !== 1" class="text-secondary-500"> × {{ ligne.quantite }}</span><span v-if="ligne.compte" class="block text-xs text-secondary-500">{{ ligne.compte.numero }}</span></template>
                <template #prix="{ ligne }">
                    <form v-if="enCours === ligne.id" class="flex items-end justify-end gap-2" @submit.prevent="prix.put(route('comptes.actes.update', ligne.id), { preserveScroll: true, onSuccess: () => { enCours = null; } })">
                        <Champ id="quantite" v-model="prix.quantite" class="w-24" type="number" min="0.01" step="0.01" label="Quantité" :error="prix.errors.quantite" />
                        <Champ id="prix" v-model="prix.prix" class="w-28" type="number" min="0" step="0.01" label="Prix" :error="prix.errors.prix" />
                        <Champ id="devise" v-model="prix.devise" class="w-24" type="select" label="Devise" :options="devises" />
                        <Bouton type="submit" :disabled="prix.processing">OK</Bouton>
                    </form>
                    <template v-else-if="ligne.prix !== null">{{ montant(ligne.quantite * ligne.prix, ligne.devise) }}</template>
                    <span v-else class="text-warning-700">Aucun tarif</span>
                </template>
                <template #actions="{ ligne }">
                    <BoutonLigne v-if="peutRoute('comptes.actes.update') && enCours !== ligne.id" action="modifier" :titre="ligne.prix === null ? 'Donner un prix' : 'Corriger le prix'" @click="corriger(ligne)" />
                    <BoutonLigne v-if="peutRoute('comptes.actes.retirer')" action="supprimer" titre="Retirer" @click="retirer(ligne)" />
                </template>
            </TableauSimple>
            <div v-if="attente.length" class="mt-5 flex flex-wrap items-end justify-between gap-4 border-t border-secondary-100 pt-5">
                <dl class="space-y-1 text-sm text-secondary-700">
                    <div v-for="[devise, somme] in total" :key="devise"><dt class="inline">Total : </dt><dd class="inline font-semibold">{{ montant(somme, devise) }}</dd><template v-if="taux">, dont environ {{ montant(somme * (100 - taux) / 100, devise) }} pour le patient</template></div>
                    <div v-if="payeurs.length" class="text-secondary-500">Prise en charge : {{ payeurs.map((p) => `${p.nom} (${p.taux} %)`).join(', ') }}</div>
                </dl>
                <Bouton v-if="peutRoute('comptes.facturer')" :disabled="form.processing || !form.actes.length" @click="form.post(route('comptes.facturer', patient.id), { preserveScroll: true })">Préparer la facture</Bouton>
            </div>
            <InputError :message="form.errors.actes" />
        </Carte>
        <Carte v-if="provisoire.length" titre="Séjour en cours" aide="Ajouté à la facture au moment de la sortie.">
            <TableauSimple :colonnes="[{ key: 'libelle', label: 'Prestation' }, { key: 'quantite', label: 'Quantité', droite: true }, { key: 'prix', label: 'Montant à ce jour', droite: true }]" :lignes="provisoire">
                <template #prix="{ ligne }">{{ ligne.prix ? montant(ligne.quantite * ligne.prix, ligne.devise) : 'Prix à fixer' }}</template>
            </TableauSimple>
        </Carte>
        <Carte titre="Comptes">
            <TableauSimple :colonnes="[{ key: 'numero', label: 'Numéro' }, { key: 'type', label: 'Type' }, { key: 'ouvert_le', label: 'Ouvert' }, { key: 'ferme_le', label: 'Fermé' }]" :lignes="comptes" vide="Aucun compte ouvert pour ce patient.">
                <template #ouvert_le="{ ligne }">{{ dateHeure(ligne.ouvert_le) }}</template>
                <template #ferme_le="{ ligne }">{{ ligne.ferme_le ? dateHeure(ligne.ferme_le) : 'En cours' }}</template>
            </TableauSimple>
        </Carte>
        <Carte v-if="passes.length" titre="Actes traités">
            <TableauSimple :colonnes="[{ key: 'realise_le', label: 'Date' }, { key: 'libelle', label: 'Acte' }, { key: 'prix', label: 'Montant', droite: true }, { key: 'statut', label: 'Suite' }]" :lignes="passes">
                <template #realise_le="{ ligne }">{{ dateHeure(ligne.realise_le) }}</template>
                <template #prix="{ ligne }">{{ ligne.prix === null ? '' : montant(ligne.quantite * ligne.prix, ligne.devise) }}</template>
                <template #statut="{ ligne }"><Link v-if="ligne.facture && peutRoute('factures.show')" class="text-primary-600 hover:underline" :href="route('factures.show', ligne.facture.id)">{{ ligne.facture.num_facture }}</Link><span v-else>{{ ligne.statut }}<template v-if="ligne.motif"> : {{ ligne.motif }}</template></span></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
