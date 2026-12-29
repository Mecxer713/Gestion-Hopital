<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Modal from '@/Components/Modal.vue';

/** Fenêtre d'import : télécharger le modèle, le remplir, l'envoyer. */
const props = defineProps({ ouvert: Boolean, envoi: { type: String, required: true }, modele: { type: String, required: true } });
const emit = defineEmits(['fermer']);
const form = useForm({ fichier: null });
const cle = ref(0);
const fermer = () => { form.reset(); form.clearErrors(); cle.value++; emit('fermer'); };
const envoyer = () => form.post(props.envoi, { preserveScroll: true, onSuccess: fermer });
</script>

<template>
    <Modal :show="ouvert" max-width="lg" @close="fermer">
        <form class="space-y-5 p-6" @submit.prevent="envoyer">
            <h3 class="text-lg font-bold text-secondary-900">Importer depuis Excel</h3>
            <ol class="list-decimal space-y-3 pl-5 text-sm text-secondary-700">
                <li>Téléchargez le <a :href="modele" class="font-semibold text-primary-600 hover:underline">modèle Excel</a>. Sa deuxième ligne est un exemple à remplacer.</li>
                <li>Remplissez une ligne par fiche, sans changer la première ligne.</li>
                <li>Choisissez votre fichier, puis importez.</li>
            </ol>
            <input :key="cle" type="file" required accept=".xlsx,.xls,.csv" aria-label="Fichier Excel" class="block w-full text-sm" @change="form.fichier = $event.target.files[0]; form.clearErrors()">
            <p v-if="form.errors.fichier" class="max-h-60 overflow-y-auto whitespace-pre-line rounded-xl bg-danger-50 p-4 text-sm text-danger-700" role="alert">{{ form.errors.fichier }}</p>
            <p class="text-xs text-secondary-500">Si une ligne contient une erreur, rien n'est enregistré et les lignes à corriger sont affichées.</p>
            <div class="flex justify-end gap-3"><Bouton variante="neutre" @click="fermer">Annuler</Bouton><Bouton type="submit" :disabled="form.processing || !form.fichier">Importer</Bouton></div>
        </form>
    </Modal>
</template>
