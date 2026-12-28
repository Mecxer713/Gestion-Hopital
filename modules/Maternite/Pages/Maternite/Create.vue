<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import { aujourdhui } from '@/format';
import PatientSelect from '@modules/Patients/Components/PatientSelect.vue';

const props = defineProps({ patient: Object });
const form = useForm({ patient_id: props.patient?.id ?? null, dernieres_regles: '', terme_prevu: '', gestite: null, parite: null, risques: '' });
</script>

<template>
    <PageModule titre="Ouvrir un suivi de grossesse" :retour="route('maternite.index')" largeur="max-w-3xl">
        <Carte>
            <form class="grid items-start gap-5 sm:grid-cols-2" @submit.prevent="form.post(route('maternite.store'))">
                <PatientSelect v-model="form.patient_id" class="sm:col-span-2" label="Patiente" :initial="patient" :error="form.errors.patient_id" />
                <Champ id="dernieres_regles" v-model="form.dernieres_regles" type="date" label="Premier jour des dernières règles" :max="aujourdhui()" aide="Le terme est calculé à 40 semaines." :error="form.errors.dernieres_regles" />
                <Champ id="terme_prevu" v-model="form.terme_prevu" type="date" label="Terme prévu à l'échographie" aide="Si vous le connaissez, il remplace le calcul." :error="form.errors.terme_prevu" />
                <Champ id="gestite" v-model="form.gestite" type="number" min="1" max="30" label="Gestité" aide="Nombre de grossesses, celle-ci comprise." :error="form.errors.gestite" />
                <Champ id="parite" v-model="form.parite" type="number" min="0" max="30" label="Parité" aide="Nombre d'accouchements déjà faits." :error="form.errors.parite" />
                <Champ id="risques" v-model="form.risques" type="textarea" class="sm:col-span-2" label="Facteurs de risque" placeholder="Césarienne antérieure, drépanocytose, tension élevée" :error="form.errors.risques" />
                <div class="flex justify-end sm:col-span-2"><Bouton type="submit" :disabled="form.processing">Ouvrir le suivi</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
