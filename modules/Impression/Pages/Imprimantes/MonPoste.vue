<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ postes: Array, actuel: Number });
const form = useForm({ poste_id: props.actuel ?? null });
</script>

<template>
    <PageModule titre="Mon poste de travail" sous-titre="Dites une fois sur quel ordinateur vous êtes. Les impressions utiliseront ses imprimantes." largeur="max-w-2xl">
        <Carte>
            <p v-if="!postes.length" class="text-sm text-secondary-500">Aucun poste n'est encore enregistré. Un administrateur les ajoute dans « Imprimantes ».</p>
            <form v-else class="flex flex-wrap items-end gap-4" @submit.prevent="form.post(route('postes.definir'))">
                <Champ id="poste_id" v-model="form.poste_id" class="flex-1" type="select" label="Cet ordinateur est" :options="[{ value: null, label: 'Non précisé' }, ...postes]" :error="form.errors.poste_id" />
                <Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton>
            </form>
        </Carte>
    </PageModule>
</template>
