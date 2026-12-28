<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Validation from '@/Components/Validation.vue';
import { peut, peutRoute } from '@/droits';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import { dateHeure } from '@/format';

const props = defineProps({ demande: Object, taille_max: Number });
const signe = computed(() => props.demande.statut === 'Interprété');
const depot = useForm({ fichiers: [] });
const champ = ref(null);
const deposer = () => depot.post(route('imagerie.images.store', props.demande.id), { preserveScroll: true, onSuccess: () => { depot.reset(); champ.value.value = ''; } });
const erreurDepot = computed(() => depot.errors.fichiers || Object.entries(depot.errors).find(([cle]) => cle.startsWith('fichiers.'))?.[1]);
const plan = useForm({ planifie_le: props.demande.planifie_le?.replace(' ', 'T') || '', duree: props.demande.duree, salle: props.demande.salle || '' });
const interpretation = useForm({ compte_rendu: props.demande.compte_rendu || '', conclusion: props.demande.conclusion || '' });
const retirer = (image) => {
    if (confirm(`Retirer « ${image.nom} » ? Le fichier sera effacé.`)) router.delete(route('imagerie.images.destroy', [props.demande.id, image.id]), { preserveScroll: true });
};
const supprimer = () => {
    if (confirm(`Supprimer la demande ${props.demande.num_demande} ?`)) router.delete(route('imagerie.destroy', props.demande.id));
};
const taille = (o) => (o > 1048576 ? `${(o / 1048576).toFixed(1)} Mo` : `${Math.ceil(o / 1024)} Ko`);
</script>

<template>
    <PageModule :titre="`${demande.modalite} : ${demande.region}`" :sous-titre="`${demande.num_demande} · ${demande.statut}`" :retour="route('imagerie.index')" largeur="max-w-5xl">
        <template #actions>
            <Bouton v-if="demande.statut === 'Demandé' && peutRoute('imagerie.destroy')" variante="danger" @click="supprimer">Supprimer</Bouton>
            <Imprimer type="imagerie" :id="demande.id" texte="Étiquette" />
            <Imprimer v-if="signe && peut('IMAGERIE:PRINT')" genre="document" type="imagerie" :id="demande.id" texte="Imprimer" />
            <Bouton v-if="signe" externe target="_blank" :href="route('imagerie.pdf', demande.id)">Compte rendu (PDF)</Bouton>
        </template>
        <Carte titre="Demande">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-secondary-500">Patient</dt><dd><Link class="text-primary-600 hover:underline" :href="route('patients.show', demande.patient.id)">{{ demande.patient.nom_pat }}</Link> ({{ demande.patient.num_dossier }})</dd></div>
                <div><dt class="text-xs text-secondary-500">Prescripteur</dt><dd>{{ demande.prescripteur }}, le {{ dateHeure(demande.created_at) }}</dd></div>
                <div><dt class="text-xs text-secondary-500">Priorité</dt><dd :class="{ 'font-semibold text-danger-700': demande.urgent }">{{ demande.urgent ? 'Urgente' : 'Normale' }}</dd></div>
                <div class="sm:col-span-3"><dt class="text-xs text-secondary-500">Indication</dt><dd class="whitespace-pre-line">{{ demande.indication }}</dd></div>
            </dl>
        </Carte>
        <Carte titre="Rendez-vous d'imagerie">
            <form v-if="!signe && peutRoute('imagerie.planifier')" class="grid items-start gap-4 sm:grid-cols-4" @submit.prevent="plan.put(route('imagerie.planifier', demande.id), { preserveScroll: true })">
                <Champ id="planifie_le" v-model="plan.planifie_le" type="datetime-local" label="Date et heure" required :error="plan.errors.planifie_le" />
                <Champ id="duree" v-model="plan.duree" type="number" min="5" max="480" label="Durée (minutes)" required :error="plan.errors.duree" />
                <Champ id="salle" v-model="plan.salle" label="Salle" required :error="plan.errors.salle" />
                <Bouton class="mt-7" type="submit" :disabled="plan.processing">Planifier</Bouton>
            </form>
            <p v-else class="text-sm text-secondary-700">{{ demande.planifie_le ? `${dateHeure(demande.planifie_le)}, ${demande.salle}` : 'Pas encore planifié.' }}</p>
        </Carte>
        <Carte titre="Images et documents">
            <p v-if="!demande.images.length" class="text-sm text-secondary-500">Aucun fichier pour le moment.</p>
            <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="i in demande.images" :key="i.id" class="overflow-hidden rounded-xl border border-secondary-200">
                    <a :href="route('imagerie.images.show', [demande.id, i.id])" target="_blank" rel="noopener" class="flex h-44 items-center justify-center bg-secondary-900 text-sm font-semibold text-white">
                        <img v-if="i.type === 'image'" :src="route('imagerie.images.show', [demande.id, i.id])" :alt="i.nom" loading="lazy" class="h-full w-full object-contain">
                        <span v-else>{{ i.type === 'pdf' ? 'Ouvrir le PDF' : 'Télécharger le fichier DICOM' }}</span>
                    </a>
                    <div class="flex items-center justify-between gap-2 p-3 text-xs text-secondary-600"><span class="truncate" :title="i.nom">{{ i.nom }} · {{ taille(i.taille) }}</span><button v-if="!signe && peutRoute('imagerie.images.destroy')" type="button" class="text-danger-600 hover:underline" @click="retirer(i)">Retirer</button></div>
                </li>
            </ul>
            <form v-if="!signe && peutRoute('imagerie.images.store')" class="mt-5 flex flex-wrap items-end gap-4" @submit.prevent="deposer">
                <div>
                    <InputLabel for="fichiers" value="Ajouter des fichiers" />
                    <input id="fichiers" ref="champ" type="file" multiple required accept=".jpg,.jpeg,.png,.pdf,.dcm,application/dicom" class="mt-2 block text-sm text-secondary-700 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700" @change="depot.fichiers = Array.from($event.target.files)">
                    <p class="mt-1 text-xs text-secondary-500">JPEG, PNG, PDF ou DICOM, {{ taille_max }} Mo au plus par fichier.</p>
                </div>
                <Bouton type="submit" :disabled="depot.processing">{{ depot.progress ? `Envoi : ${depot.progress.percentage} %` : 'Envoyer' }}</Bouton>
                <InputError class="w-full" :message="erreurDepot" />
            </form>
        </Carte>
        <Carte titre="Compte rendu" :aide="signe ? `Signé par ${demande.interprete?.name ?? 'un médecin'} le ${dateHeure(demande.interprete_le)}. Une correction se fait par avenant.` : 'Rédigé et signé par un radiologue.'">
            <form v-if="!signe && peutRoute('imagerie.interpreter')" class="space-y-5" @submit.prevent="interpretation.put(route('imagerie.interpreter', demande.id), { preserveScroll: true })">
                <Champ id="compte_rendu" v-model="interpretation.compte_rendu" type="textarea" rows="8" label="Description" required :error="interpretation.errors.compte_rendu" />
                <Champ id="conclusion" v-model="interpretation.conclusion" type="textarea" label="Conclusion" required :error="interpretation.errors.conclusion" />
                <div class="flex justify-end"><Bouton type="submit" :disabled="interpretation.processing">Signer le compte rendu</Bouton></div>
            </form>
            <template v-else-if="signe"><p class="whitespace-pre-line text-sm">{{ demande.compte_rendu }}</p><p class="mt-4 whitespace-pre-line text-sm font-semibold">{{ demande.conclusion }}</p></template>
            <p v-else class="text-sm text-secondary-500">En attente de l'interprétation d'un radiologue.</p>
        </Carte>
        <Validation :piece="demande" avenant="imagerie.avenant" />
    </PageModule>
</template>
