<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import ChampsLibres from '@/Components/ChampsLibres.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ patient: Object, formulaire: Object });
const form = useForm({ valeurs: {} });
</script>

<template>
    <PageModule :titre="formulaire.titre" :sous-titre="`${patient.nom_pat}, dossier ${patient.num_dossier}`" :retour="route('fiches-patient.choisir', patient.id)" largeur="max-w-4xl">
        <Carte aide="Les questions marquées * sont exigées au moment de valider la fiche.">
            <form class="space-y-6" @submit.prevent="form.post(route('fiches-patient.store', [props.patient.id, props.formulaire.id]))">
                <ChampsLibres v-model="form.valeurs" :champs="formulaire.champs" :erreurs="form.errors" />
                <div class="flex justify-end"><Bouton type="submit" :disabled="form.processing">Enregistrer le brouillon</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
