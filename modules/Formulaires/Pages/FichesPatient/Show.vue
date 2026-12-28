<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import ChampsLibres from '@/Components/ChampsLibres.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import Validation from '@/Components/Validation.vue';
import { peut, peutRoute } from '@/droits';
import { dateHeure } from '@/format';

const props = defineProps({ fiche: Object, reponses: Array });
const form = useForm({ valeurs: { ...props.fiche.valeurs } });
const modifiable = computed(() => !props.fiche.valide_le && peutRoute('fiches-patient.update'));
const erreurs = computed(() => ({ ...usePage().props.errors, ...form.errors }));
const supprimer = () => confirm('Supprimer ce brouillon ?') && router.delete(route('fiches-patient.destroy', props.fiche.id));
</script>

<template>
    <PageModule :titre="fiche.titre" :sous-titre="`${fiche.patient.nom_pat}, dossier ${fiche.patient.num_dossier}. Remplie le ${dateHeure(fiche.created_at)} par ${fiche.user?.name || 'inconnu'}`" :retour="route('patients.show', fiche.patient.id)" largeur="max-w-4xl">
        <template #actions>
            <Imprimer v-if="peut('FICHES_PATIENT:PRINT')" genre="document" type="fiche" :id="fiche.id" texte="Imprimante du poste" />
            <Bouton variante="neutre" externe target="_blank" :href="route('fiches-patient.pdf', fiche.id)">Imprimer</Bouton>
            <Bouton v-if="!fiche.valide_le && peutRoute('fiches-patient.destroy')" variante="neutre" @click="supprimer">Supprimer</Bouton>
        </template>
        <p v-if="Object.keys(erreurs).length" class="rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm text-danger-800" role="alert">{{ erreurs.validation || 'Complétez les réponses signalées ci-dessous.' }}</p>
        <Carte v-if="modifiable">
            <form class="space-y-6" @submit.prevent="form.put(route('fiches-patient.update', fiche.id), { preserveScroll: true })">
                <ChampsLibres v-model="form.valeurs" :champs="fiche.champs" :erreurs="erreurs" />
                <div class="flex items-center justify-end gap-4"><span v-if="form.isDirty" class="text-sm text-warning-700">Enregistrez avant de valider.</span><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
            </form>
        </Carte>
        <Carte v-else>
            <dl class="grid gap-4 sm:grid-cols-2">
                <template v-for="r in reponses" :key="r.cle">
                    <h3 v-if="r.type === 'section'" class="border-b border-secondary-100 pb-2 pt-3 text-sm font-semibold text-primary-700 sm:col-span-2">{{ r.libelle }}</h3>
                    <div v-else :class="r.type === 'long' ? 'sm:col-span-2' : ''"><dt class="text-xs font-medium text-secondary-500">{{ r.libelle }}</dt><dd class="whitespace-pre-line break-words text-sm text-secondary-900">{{ r.texte }}</dd></div>
                </template>
            </dl>
        </Carte>
        <Validation v-if="!form.isDirty" :piece="fiche" valider="fiches-patient.valider" avenant="fiches-patient.avenant" />
    </PageModule>
</template>
