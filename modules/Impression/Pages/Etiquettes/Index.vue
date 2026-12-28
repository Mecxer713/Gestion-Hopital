<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import { peutRoute } from '@/droits';

defineProps({ types: Array });
const creer = (type) => router.post(route('etiquettes.store'), { type });
const supprimer = (m) => confirm(`Supprimer le modèle « ${m.nom} » ?`) && router.delete(route('etiquettes.destroy', m.id), { preserveScroll: true });
</script>

<template>
    <PageModule titre="Étiquettes" sous-titre="Chaque étiquette a un modèle prêt à l'emploi. Créez le vôtre pour changer la taille, le texte, les codes ou le logo.">
        <template #actions><Bouton variante="neutre" :href="route('imprimantes.index')">Imprimantes et postes</Bouton></template>
        <div class="grid items-start gap-6 lg:grid-cols-2">
            <Carte v-for="t in types" :key="t.cle" :titre="t.titre" :aide="`Module ${t.module}, format fourni ${t.taille}`">
                <p v-if="!t.modeles.length" class="text-sm text-secondary-500">Vous utilisez le modèle fourni.</p>
                <ul v-else class="divide-y divide-secondary-100 text-sm">
                    <li v-for="m in t.modeles" :key="m.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span><component :is="peutRoute('etiquettes.edit') ? Link : 'span'" class="font-medium text-primary-600" :href="route('etiquettes.edit', m.id)">{{ m.nom }}</component><span class="text-secondary-500"> {{ m.largeur }} x {{ m.hauteur }} mm{{ m.defaut ? ', utilisé par défaut' : '' }}</span></span>
                        <span class="flex gap-2"><Bouton variante="neutre" externe target="_blank" :href="route('etiquettes.essai', m.id)">Essai</Bouton><Bouton v-if="peutRoute('etiquettes.destroy')" variante="neutre" @click="supprimer(m)">Supprimer</Bouton></span>
                    </li>
                </ul>
                <div v-if="peutRoute('etiquettes.store')" class="mt-4 flex justify-end"><Bouton variante="neutre" @click="creer(t.cle)">{{ t.modeles.length ? 'Autre modèle' : 'Personnaliser' }}</Bouton></div>
            </Carte>
        </div>
    </PageModule>
</template>
