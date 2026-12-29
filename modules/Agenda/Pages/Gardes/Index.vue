<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { peut, peutRoute } from '@/droits';
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import dayjs from 'dayjs';
import { Download } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import { date } from '@/format';

const props = defineProps({ tout: Boolean, lundi: String, gardes: Array, agents: Array, types: Array });

const jours = computed(() => ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'].map((nom, i) => {
    const jour = dayjs(props.lundi).add(i, 'day').format('YYYY-MM-DD');
    // Une garde de nuit apparaît sur ses deux jours.
    const lignes = props.gardes.filter((g) => g.debut.slice(0, 10) <= jour && g.fin > `${jour} 00:00`);
    return { nom, jour, lignes };
}));
const heures = (g, jour) => {
    const debut = g.debut.startsWith(jour) ? g.debut.slice(11, 16) : '00:00';
    const fin = g.fin.startsWith(jour) ? g.fin.slice(11, 16) : '24:00';
    return debut === '00:00' && fin === '24:00' ? 'Toute la journée' : `${debut} à ${fin}`;
};
const couleurs = {
    Service: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    Garde: 'bg-primary-50 text-primary-800 border-primary-200',
    Astreinte: 'bg-amber-50 text-amber-800 border-amber-200',
    Absence: 'bg-rose-50 text-rose-800 border-rose-200',
};
const aller = (semaines) => router.get(route('gardes.index'), { semaine: dayjs(props.lundi).add(semaines * 7, 'day').format('YYYY-MM-DD') }, { preserveState: true, preserveScroll: true });

const form = useForm({ user_id: null, type: 'Service', debut: `${props.lundi}T08:00`, fin: `${props.lundi}T16:00`, note: '', semaines: 1 });
const retirer = (g) => {
    if (confirm(`Retirer ${g.user?.name} du planning (${g.type}) ?`)) router.delete(route('gardes.destroy', g.id), { preserveScroll: true });
};
</script>

<template>
    <PageModule :titre="tout ? 'Planning du personnel' : 'Mon planning'" :sous-titre="`Semaine du ${date(lundi)}`">
        <template #actions>
            <Bouton v-if="peut('PLANNING:EXPORT')" variante="neutre" externe :href="route('gardes.index', { semaine: lundi, excel: 1 })"><Download class="h-4 w-4" />Exporter</Bouton>
            <Bouton v-if="peutRoute('gardes.valider') && gardes.some((g) => !g.valide_le)" @click="router.post(route('gardes.valider'), { semaine: lundi }, { preserveScroll: true })">Valider la semaine</Bouton>
            <Bouton variante="neutre" @click="aller(-1)">Semaine précédente</Bouton>
            <Bouton variante="neutre" :href="route('gardes.index')">Aujourd'hui</Bouton>
            <Bouton variante="neutre" @click="aller(1)">Semaine suivante</Bouton>
        </template>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-7">
            <section v-for="j in jours" :key="j.jour" class="rounded-2xl border bg-white p-3" :class="j.jour === dayjs().format('YYYY-MM-DD') ? 'border-primary-400' : 'border-secondary-200'">
                <h3 class="mb-2 text-sm font-semibold text-secondary-900">{{ j.nom }} <span class="font-normal text-secondary-500">{{ date(j.jour).slice(0, 5) }}</span></h3>
                <p v-if="!j.lignes.length" class="text-xs text-secondary-500">Personne de prévu</p>
                <div v-for="g in j.lignes" :key="g.id" class="mb-2 rounded-lg border p-2 text-xs" :class="couleurs[g.type]">
                    <p class="font-semibold">{{ g.user?.name }}</p>
                    <p>{{ g.type }} · {{ heures(g, j.jour) }}</p>
                    <p v-if="g.note">{{ g.note }}</p>
                    <p v-if="!g.valide_le" class="italic">À valider</p>
                    <button v-if="peut('PLANNING:DELETE')" type="button" class="mt-1 underline" :aria-label="`Retirer ${g.user?.name}`" @click="retirer(g)">Retirer</button>
                </div>
            </section>
        </div>

        <Carte v-if="peut('PLANNING:CREATE')" titre="Ajouter au planning" aide="Une absence empêche de donner un rendez-vous ou une opération à cette personne. Une astreinte la laisse disponible.">
            <form class="grid items-start gap-4 sm:grid-cols-3" @submit.prevent="form.post(route('gardes.store'), { preserveScroll: true, onSuccess: () => form.reset('user_id', 'note', 'semaines') })">
                <Champ id="user_id" v-model="form.user_id" type="select" label="Agent" required :options="[{ value: null, label: 'Choisir' }, ...agents.map((a) => ({ value: a.id, label: a.role ? `${a.name} (${a.role})` : a.name }))]" :error="form.errors.user_id" />
                <Champ id="type" v-model="form.type" type="select" label="Type" :options="types" :error="form.errors.type" />
                <Champ id="semaines" v-model="form.semaines" type="number" min="1" max="12" label="Répéter pendant (semaines)" required :error="form.errors.semaines" />
                <Champ id="debut" v-model="form.debut" type="datetime-local" label="Début" required :error="form.errors.debut" />
                <Champ id="fin" v-model="form.fin" type="datetime-local" label="Fin" required :error="form.errors.fin" />
                <Champ id="note" v-model="form.note" label="Note" placeholder="Facultatif" :error="form.errors.note" />
                <div class="flex justify-end sm:col-span-3"><Bouton type="submit" :disabled="form.processing">Ajouter</Bouton></div>
            </form>
        </Carte>
    </PageModule>
</template>
