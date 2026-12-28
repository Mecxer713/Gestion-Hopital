<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import { peutRoute } from '@/droits';

/** Réglage des droits d'un rôle, ou d'une seule personne. */
const props = defineProps({ cible: Object, codes: Array, depart: Array, modules: Object, accordables: Array });
const personne = props.cible.type === 'personne';
const routeRegler = personne ? 'droits.personne.update' : 'roles.update';
const modifiable = peutRoute(routeRegler);
const reglables = Object.values(props.modules).flat().flatMap((r) => r.actions.map((a) => a.code));
const form = useForm({ codes: props.codes.filter((c) => reglables.includes(c)), libelle: props.cible.nom, description: props.cible.description });

const terme = ref('');
const visibles = computed(() => Object.entries(props.modules).map(([module, ressources]) => [module, ressources.filter((r) => `${module} ${r.libelle} ${r.code} ${r.actions.map((a) => a.libelle).join(' ')}`.toLowerCase().includes(terme.value.toLowerCase()))]).filter(([, r]) => r.length));
const change = (code) => form.codes.includes(code) !== props.depart.includes(code);
const basculer = (r) => {
    const siens = r.actions.map((a) => a.code).filter((c) => props.accordables.includes(c));
    form.codes = siens.every((c) => form.codes.includes(c)) ? form.codes.filter((c) => !siens.includes(c)) : [...new Set([...form.codes, ...siens])];
};
const retablir = () => {
    if (personne) { form.codes = props.depart.filter((c) => reglables.includes(c)); return; }
    if (confirm('Rétablir les droits de départ de ce rôle ?')) router.post(route('roles.depart', props.cible.id), {}, { preserveScroll: true, onSuccess: () => { form.codes = props.codes.filter((c) => reglables.includes(c)); } });
};
</script>

<template>
    <PageModule :titre="`Droits : ${cible.nom}`" :sous-titre="cible.description" :retour="personne ? route('platform.users.index') : route('roles.index')">
        <template #actions>
            <Bouton v-if="modifiable && !cible.cree" variante="neutre" @click="retablir">{{ personne ? 'Reprendre les droits des rôles' : 'Rétablir les droits de départ' }}</Bouton>
            <Bouton v-if="modifiable" :disabled="form.processing" @click="form.put(route(routeRegler, cible.id), { preserveScroll: true })">Enregistrer</Bouton>
        </template>
        <Carte>
            <div class="grid gap-4 sm:grid-cols-3">
                <template v-if="cible.cree">
                    <Champ id="libelle" v-model="form.libelle" label="Nom du rôle" :disabled="!modifiable" :error="form.errors.libelle" />
                    <Champ id="description" v-model="form.description" label="Pour qui" :disabled="!modifiable" :error="form.errors.description" />
                </template>
                <Champ id="terme" v-model="terme" label="Chercher un droit" placeholder="facture, valider, laboratoire..." />
                <p class="self-end text-sm text-secondary-500">{{ form.codes.length }} droits actifs. Un point bleu marque un écart avec {{ personne ? 'les rôles de la personne' : 'les droits de départ' }}.</p>
            </div>
        </Carte>
        <div class="grid gap-6 lg:grid-cols-2">
            <Carte v-for="[module, ressources] in visibles" :key="module" :titre="module">
                <fieldset v-for="r in ressources" :key="r.code" class="border-t border-secondary-100 py-3 first:border-0" :disabled="!modifiable">
                    <legend class="contents"><span class="flex items-center justify-between gap-3 text-sm font-semibold text-secondary-900">
                        <span>{{ r.libelle }}<span v-if="r.clinique" class="ml-2 rounded-full bg-rose-50 px-2 py-0.5 text-xs font-normal text-rose-700">Secret médical</span></span>
                        <button v-if="modifiable" type="button" class="text-xs font-medium text-primary-600 hover:underline" @click="basculer(r)">Tout ou rien</button>
                    </span></legend>
                    <div class="mt-2 grid gap-x-4 gap-y-1.5 sm:grid-cols-2">
                        <label v-for="a in r.actions" :key="a.code" class="flex items-start gap-2 text-sm" :class="accordables.includes(a.code) ? 'text-secondary-800' : 'text-secondary-400'" :title="a.code">
                            <input v-model="form.codes" type="checkbox" :value="a.code" :disabled="!accordables.includes(a.code)" class="mt-0.5 rounded border-secondary-300">
                            <span>{{ a.libelle }}<span v-if="change(a.code) && !cible.cree" class="ml-1.5 inline-block h-2 w-2 rounded-full bg-primary-500" title="Différent du départ" /></span>
                        </label>
                    </div>
                </fieldset>
            </Carte>
        </div>
    </PageModule>
</template>
