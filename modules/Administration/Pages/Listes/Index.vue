<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Download, Lock, Search, Upload } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import ImportExcel from '@/Components/ImportExcel.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';
import { peut } from '@/droits';

const props = defineProps({ listes: Array, hopital: String, excel: Boolean, import: Object });
const code = ref(new URLSearchParams(window.location.search).get('liste') || props.listes[0]?.code);
const liste = computed(() => props.listes.find((l) => l.code === code.value) || props.listes[0]);
const terme = ref('');
const simple = (t) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const trouvees = computed(() => props.listes.filter((l) => simple([l.libelle, ...l.options.map((o) => o.valeur)].join(' ')).includes(simple(terme.value.trim()))));
const form = useForm({ valeur: '' });
const erreur = ref('');
const importer = ref(false);
const choisir = (c) => { code.value = c; form.reset(); form.clearErrors(); erreur.value = ''; };
const options = { preserveScroll: true, preserveState: true, onStart: () => { erreur.value = ''; }, onError: (e) => { erreur.value = e.valeur; } };
const ajouter = () => form.post(route('listes.store', liste.value.code), { preserveScroll: true, onSuccess: () => form.reset() });
const regler = (o, reglage) => router.put(route('listes.update', liste.value.code), { valeur: o.valeur, ...reglage }, options);
const supprimer = (o) => confirm(`Supprimer « ${o.valeur} » ? Les fiches qui portent ce choix le gardent, mais les rapports le compteront dans « Autre ». Pour l'éviter, masquez-le.`)
    && router.delete(route('listes.destroy', liste.value.code), { ...options, data: { valeur: o.valeur } });
</script>

<template>
    <PageModule titre="Listes de choix" sous-titre="Ajoutez, masquez ou rangez les options proposées dans les formulaires. Les fiches déjà enregistrées ne changent pas.">
        <template #actions>
            <Bouton v-if="props.import && hopital" variante="neutre" @click="importer = true"><Upload class="h-4 w-4" />Importer</Bouton>
            <Bouton v-if="excel" variante="neutre" externe :href="route('listes.export')"><Download class="h-4 w-4" />Exporter</Bouton>
        </template>
        <p v-if="!hopital" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Choisissez d'abord un hôpital : chaque hôpital a ses propres listes.</p>
        <div class="grid items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
            <Carte>
                <div class="relative">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-secondary-400" />
                    <input v-model="terme" type="search" placeholder="Chercher une liste ou une option" aria-label="Chercher une liste ou une option" class="block w-full rounded-xl border-secondary-200 py-2 pl-9 text-sm">
                </div>
                <ul class="mt-3 max-h-72 space-y-1 overflow-y-auto lg:max-h-[65vh]">
                    <li v-for="l in trouvees" :key="l.code">
                        <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm" :class="l.code === liste.code ? 'bg-primary-50 font-semibold text-primary-700' : 'text-secondary-700 hover:bg-secondary-50'" :aria-current="l.code === liste.code" @click="choisir(l.code)">
                            <span>{{ l.libelle }}</span><span class="text-xs text-secondary-500">{{ l.options.filter((o) => o.actif).length }}</span>
                        </button>
                    </li>
                    <li v-if="!trouvees.length" class="px-3 py-2 text-sm text-secondary-500">Aucune liste trouvée.</li>
                </ul>
            </Carte>
            <Carte v-if="liste" :titre="liste.libelle" :aide="liste.aide">
                <form v-if="peut('LISTES:CREATE') && hopital" class="mb-5 flex flex-wrap items-end gap-3" @submit.prevent="ajouter">
                    <Champ id="valeur" v-model="form.valeur" label="Nouvelle option" maxlength="60" required class="min-w-[14rem] flex-1" :error="form.errors.valeur" />
                    <Bouton type="submit" :disabled="form.processing || !form.valeur.trim()">Ajouter</Bouton>
                </form>
                <InputError class="mb-3" :message="erreur" />
                <ul class="divide-y divide-secondary-100 rounded-xl border border-secondary-200">
                    <li v-for="(o, i) in liste.options" :key="o.valeur" class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <div class="min-w-0 text-sm">
                            <span class="font-medium" :class="o.actif ? 'text-secondary-900' : 'text-secondary-400 line-through'">{{ o.valeur }}</span>
                            <span v-if="o.ajoutee" class="ml-2 rounded-full bg-primary-50 px-2 py-0.5 text-xs text-primary-700">Ajoutée</span>
                            <span v-if="!o.actif" class="ml-2 text-xs text-secondary-500">Masquée</span>
                            <span v-if="o.fixe" class="ml-2 inline-flex items-center gap-1 text-xs text-secondary-500" title="Le logiciel se sert de cette option : elle ne peut pas être masquée."><Lock class="h-3 w-3" />Fixe</span>
                        </div>
                        <div v-if="hopital" class="flex shrink-0 gap-2">
                            <template v-if="peut('LISTES:UPDATE')">
                                <BoutonLigne v-if="!o.fixe" :action="o.actif ? 'masquer' : 'montrer'" @click="regler(o, { actif: !o.actif })" />
                                <BoutonLigne action="monter" :disabled="i === 0" @click="regler(o, { sens: 'monter' })" />
                                <BoutonLigne action="descendre" :disabled="i === liste.options.length - 1" @click="regler(o, { sens: 'descendre' })" />
                            </template>
                            <BoutonLigne v-if="o.ajoutee && peut('LISTES:DELETE')" action="supprimer" @click="supprimer(o)" />
                        </div>
                    </li>
                </ul>
            </Carte>
        </div>
        <ImportExcel v-if="props.import" :ouvert="importer" :envoi="props.import.envoi" :modele="props.import.modele" @fermer="importer = false" />
    </PageModule>
</template>
