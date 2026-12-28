<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';

const props = defineProps({ patient: Object, modalites: Array, prescripteur: String });
const form = useForm({ patient_id: props.patient?.id ?? null, modalite: props.modalites[0], region: '', indication: '', prescripteur: props.prescripteur, urgent: false });
</script>

<template>
    <PageModule titre="Demande d'imagerie" :retour="route('imagerie.index')" largeur="max-w-3xl">
        <Carte>
            <form class="grid gap-5 sm:grid-cols-2" @submit.prevent="form.post(route('imagerie.store'))">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-2" :initial="patient" :error="form.errors.patient_id" />
                <Champ id="modalite" v-model="form.modalite" type="select" label="Examen" :options="modalites" :error="form.errors.modalite" />
                <Champ id="region" v-model="form.region" label="Région du corps" required placeholder="Ex. : thorax de face" :error="form.errors.region" />
                <Champ id="indication" v-model="form.indication" class="sm:col-span-2" type="textarea" label="Indication" required aide="Ce que l'examen doit chercher, et ce que le radiologue doit savoir." :error="form.errors.indication" />
                <Champ id="prescripteur" v-model="form.prescripteur" label="Médecin prescripteur" required :error="form.errors.prescripteur" />
                <Champ id="urgent" v-model="form.urgent" type="select" label="Priorité" :options="[{ value: false, label: 'Normale' }, { value: true, label: 'Urgente' }]" />
                <div class="flex justify-end sm:col-span-2"><Bouton type="submit" :disabled="form.processing">Enregistrer la demande</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
