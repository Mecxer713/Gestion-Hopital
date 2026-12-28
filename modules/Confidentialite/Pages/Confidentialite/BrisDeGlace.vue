<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ patient: Object, heures: Number, ouvert: Boolean });
const form = useForm({ motif: '' });
</script>

<template>
    <PageModule titre="Accès d'urgence" :sous-titre="`${patient.nom_pat}, dossier ${patient.num_dossier}`" :retour="route('patients.show', patient.id)" largeur="max-w-2xl">
        <Carte titre="Ce patient n'est pas dans votre service">
            <p v-if="ouvert" class="text-sm text-secondary-700">Votre accès d'urgence est déjà ouvert.</p>
            <form v-else class="space-y-5" @submit.prevent="form.post(route('acces-urgence.store', patient.id))">
                <p class="text-sm text-secondary-700">En cas d'urgence, vous pouvez modifier son dossier pendant {{ heures }} heures. L'accès et son motif sont inscrits au journal, et la direction médicale est prévenue tout de suite.</p>
                <Champ id="motif" v-model="form.motif" type="textarea" label="Motif de l'urgence" required minlength="10" maxlength="500" :error="form.errors.motif" />
                <div class="flex justify-end"><Bouton type="submit" variante="danger" :disabled="form.processing">Ouvrir l'accès d'urgence</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
