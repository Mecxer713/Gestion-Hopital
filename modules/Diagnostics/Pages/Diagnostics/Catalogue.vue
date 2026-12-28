<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';

const props = defineProps({ codes: Object, filters: Object });
const search = ref(props.filters.search || '');
const envoi = useForm({ fichier: null });
const basculer = (code, champ) => router.put(route('diagnostics.catalogue.update', code.id), { a_declarer: code.a_declarer, actif: code.actif, [champ]: !code[champ] }, { preserveScroll: true, preserveState: true });
</script>

<template>
    <PageModule titre="Catalogue des diagnostics" sous-titre="Les codes proposés aux médecins." :retour="route('diagnostics.index')">
        <Carte titre="Charger des codes" aide="Fichier CSV avec les colonnes code, libelle et, au besoin, a_declarer (oui ou non). Un code déjà présent est mis à jour.">
            <form class="flex flex-wrap items-center gap-4" @submit.prevent="envoi.post(route('diagnostics.catalogue.importer'), { preserveScroll: true, onSuccess: () => envoi.reset() })">
                <input type="file" required accept=".csv,.txt" aria-label="Fichier CSV" class="text-sm" @change="envoi.fichier = $event.target.files[0]">
                <Bouton type="submit" :disabled="envoi.processing">Importer</Bouton>
                <Bouton variante="neutre" @click="router.post(route('diagnostics.catalogue.depart'), {}, { preserveScroll: true })">Charger la liste de départ</Bouton>
                <InputError class="w-full" :message="envoi.errors.fichier" />
            </form>
            <p class="mt-3 text-xs text-secondary-500">La liste de départ contient 47 maladies fréquentes. Faites valider les maladies à déclarer par votre médecin directeur.</p>
        </Carte>
        <Carte>
            <form class="mb-5 flex items-end gap-4" @submit.prevent="router.get(route('diagnostics.catalogue'), search ? { search } : {}, { preserveState: true })">
                <Champ id="search" v-model="search" class="grow" label="Code ou maladie" /><Bouton type="submit">Chercher</Bouton>
            </form>
            <TableauSimple :colonnes="[{ key: 'code', label: 'Code' }, { key: 'libelle', label: 'Maladie' }, { key: 'a_declarer', label: 'À déclarer' }, { key: 'actif', label: 'Proposé aux médecins' }]" :lignes="codes.data" vide="Aucun code. Chargez la liste de départ ou votre fichier.">
                <template v-for="champ in ['a_declarer', 'actif']" :key="champ" #[champ]="{ ligne }"><input type="checkbox" :checked="ligne[champ]" :aria-label="`${champ === 'actif' ? 'Proposé' : 'À déclarer'} : ${ligne.libelle}`" class="rounded border-secondary-300 text-primary-600" @change="basculer(ligne, champ)"></template>
            </TableauSimple>
            <Pagination :page="codes" />
        </Carte>
    </PageModule>
</template>
