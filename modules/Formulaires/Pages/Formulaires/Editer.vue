<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import ChampsLibres from '@/Components/ChampsLibres.vue';
import EditeurChamps from '@/Components/EditeurChamps.vue';
import InputError from '@/Components/InputError.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ formulaire: Object, types: Object });
const f = props.formulaire;
const form = useForm({ titre: f?.titre || '', description: f?.description || '', clinique: f?.clinique ?? true, actif: f?.actif ?? true, champs: f?.champs || [] });
const enregistrer = () => (f ? form.put(route('formulaires.update', f.id)) : form.post(route('formulaires.store')));
const essai = ref({});
const apercu = computed(() => form.champs.map((c, i) => ({ ...c, cle: c.cle || `nouveau_${i}` })));
const dossier = f?.cle === 'dossier';
</script>

<template>
    <PageModule :titre="f ? f.titre : 'Nouvelle fiche'" :sous-titre="dossier ? 'Ces questions s\'ajoutent à la création et à la modification d\'un patient.' : 'Les fiches déjà remplies ne changent pas.'" :retour="route('formulaires.index')">
        <form class="grid items-start gap-6 xl:grid-cols-2" @submit.prevent="enregistrer">
            <div class="space-y-6">
                <Carte titre="Réglages">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Champ id="titre" v-model="form.titre" class="sm:col-span-2" label="Titre" required :error="form.errors.titre" />
                        <Champ id="description" v-model="form.description" class="sm:col-span-2" label="Quand l'utiliser" :error="form.errors.description" />
                        <template v-if="!dossier">
                            <Champ id="clinique" v-model="form.clinique" type="select" label="Visible par" :options="[{ value: true, label: 'Soignants seulement' }, { value: false, label: 'Soignants et accueil' }]" />
                            <Champ id="actif" v-model="form.actif" type="select" label="État" :options="[{ value: true, label: 'Active' }, { value: false, label: 'Désactivée' }]" />
                        </template>
                    </div>
                </Carte>
                <Carte titre="Questions"><EditeurChamps v-model="form.champs" :types="types" :erreurs="form.errors" /><InputError :message="form.errors.champs" /></Carte>
                <div class="flex justify-end"><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </div>
            <Carte class="xl:sticky xl:top-6" titre="Aperçu"><ChampsLibres v-model="essai" :champs="apercu" /></Carte>
        </form>
    </PageModule>
</template>
