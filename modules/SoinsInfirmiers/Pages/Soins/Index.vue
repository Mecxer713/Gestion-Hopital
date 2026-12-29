<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import NoterSoin from '@modules/SoinsInfirmiers/Components/NoterSoin.vue';
import { dateHeure } from '@/format';

const props = defineProps({ a_faire: Array, faits: Array, services: Array, service: Number });
const choisi = ref(props.service ?? null);
const colonnes = [{ key: 'prevu_le', label: 'Prévu' }, { key: 'patient', label: 'Patient' }, { key: 'libelle', label: 'Soin' }, { key: 'actions', label: '', droite: true }];
const retard = (m) => (m >= 60 ? `${Math.floor(m / 60)} h ${m % 60} min` : `${m} min`);
</script>

<template>
    <PageModule titre="Soins infirmiers" sous-titre="Les soins en retard et ceux des douze prochaines heures.">
        <template #actions><Champ v-if="services.length" id="service" v-model="choisi" type="select" label="Service" :options="[{ value: null, label: 'Tous les services' }, ...services]" @change="router.get(route('soins.index'), choisi ? { service: choisi } : {}, { preserveState: true })" /></template>
        <Carte titre="À faire">
            <TableauSimple :colonnes="colonnes" :lignes="a_faire" :par-page="50" vide="Aucun soin prévu dans les douze heures.">
                <template #prevu_le="{ ligne }">{{ dateHeure(ligne.prevu_le) }}<span v-if="ligne.retard > 0" class="block text-xs font-semibold text-danger-700">En retard de {{ retard(ligne.retard) }}</span></template>
                <template #patient="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('soins.show', ligne.patient_id)">{{ ligne.patient?.nom_pat }}</Link> <span class="text-secondary-500">{{ ligne.patient?.num_dossier }}</span></template>
                <template #libelle="{ ligne }"><span class="font-medium">{{ ligne.libelle }}</span> <span class="text-secondary-500">{{ ligne.type }}</span><span v-if="ligne.consigne" class="block text-xs text-secondary-600">{{ ligne.consigne }}</span></template>
                <template #actions="{ ligne }"><NoterSoin :soin="ligne" /></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Notés dans les douze dernières heures">
            <TableauSimple :colonnes="[{ key: 'fait_le', label: 'Heure' }, { key: 'patient', label: 'Patient' }, { key: 'libelle', label: 'Soin' }, { key: 'statut', label: 'Résultat' }, { key: 'par', label: 'Par' }]" :lignes="faits" vide="Rien pour l'instant.">
                <template #fait_le="{ ligne }">{{ dateHeure(ligne.fait_le) }}</template>
                <template #patient="{ ligne }">{{ ligne.patient?.nom_pat }}</template>
                <template #statut="{ ligne }"><span :class="ligne.statut === 'Fait' ? 'text-emerald-700' : 'text-danger-700'">{{ ligne.statut }}</span><template v-if="ligne.commentaire"> : {{ ligne.commentaire }}</template></template>
                <template #par="{ ligne }">{{ ligne.fait_par?.name }}</template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
