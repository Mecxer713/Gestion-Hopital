<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ modele: Object, titre: String, champs: Object, exemple: Object, elements: Object, logo: String, standard: Array });
const m = props.modele;
const form = useForm({ nom: m.nom, largeur: m.largeur, hauteur: m.hauteur, copies: m.copies, defaut: m.defaut, elements: m.elements.map((e) => ({ ...e })) });
const choisi = ref(0);
const actuel = computed(() => form.elements[choisi.value]);
const echelle = computed(() => Math.min(9, 640 / Math.max(form.largeur || 1, 1))); // pixels par millimètre à l'écran
const remplir = (texte) => (texte || '').replace(/\{([a-z0-9_]+)\}/g, (_, c) => props.exemple[c] ?? '');
const style = (e) => ({ left: `${e.x * echelle.value}px`, top: `${e.y * echelle.value}px`, width: `${e.largeur * echelle.value}px`, height: `${e.hauteur * echelle.value}px`,
    fontSize: `${e.taille * 0.3528 * echelle.value}px`, fontWeight: e.gras ? 'bold' : 'normal', textAlign: { centre: 'center', droite: 'right' }[e.aligne] || 'left' });
const ajouter = (type) => {
    const formes = { texte: [30, 5], code128: [40, 10], qr: [15, 15], logo: [15, 10], trait: [30, 0.3] };
    form.elements.push({ type, texte: type === 'texte' ? 'Texte' : ['code128', 'qr'].includes(type) ? `{${Object.keys(props.champs)[0]}}` : '', x: 2, y: 2, largeur: formes[type][0], hauteur: formes[type][1], taille: 9, gras: false, aligne: 'gauche' });
    choisi.value = form.elements.length - 1;
};
const retirer = () => { form.elements.splice(choisi.value, 1); choisi.value = Math.max(0, choisi.value - 1); };
const borner = (v, max) => Math.round(Math.min(Math.max(v, 0), Math.max(max, 0)) * 2) / 2; // pas de 0,5 mm
let depart = null;
const saisir = (i, ev, taille = false) => {
    choisi.value = i;
    const e = form.elements[i];
    depart = { x: ev.clientX, y: ev.clientY, taille, e, avant: { ...e } };
    ev.target.setPointerCapture(ev.pointerId);
};
const bouger = (ev) => {
    if (!depart) return;
    const { e, avant, taille } = depart;
    const [dx, dy] = [(ev.clientX - depart.x) / echelle.value, (ev.clientY - depart.y) / echelle.value];
    if (taille) { e.largeur = Math.max(0.5, borner(avant.largeur + dx, form.largeur - e.x)); e.hauteur = Math.max(e.type === 'trait' ? 0.3 : 1, borner(avant.hauteur + dy, form.hauteur - e.y)); } else { e.x = borner(avant.x + dx, form.largeur - e.largeur); e.y = borner(avant.y + dy, form.hauteur - e.hauteur); }
};
const fleches = (i, ev) => {
    const pas = { ArrowLeft: [-0.5, 0], ArrowRight: [0.5, 0], ArrowUp: [0, -0.5], ArrowDown: [0, 0.5] }[ev.key];
    if (!pas) return;
    ev.preventDefault();
    const e = form.elements[i];
    e.x = borner(e.x + pas[0], form.largeur - e.largeur);
    e.y = borner(e.y + pas[1], form.hauteur - e.hauteur);
};
const inserer = (cle) => { if (cle) actuel.value.texte = `${actuel.value.texte || ''}{${cle}}`; };
const restaurer = () => { if (confirm('Reprendre le dessin fourni avec le logiciel ?')) { form.elements = props.standard.map((e) => ({ ...e })); choisi.value = 0; } };
const erreur = computed(() => Object.values(form.errors)[0]);
</script>

<template>
    <PageModule :titre="titre" sous-titre="Glissez un élément pour le déplacer, tirez son coin pour changer sa taille." :retour="route('etiquettes.index')">
        <template #actions><Bouton variante="neutre" externe target="_blank" :href="route('etiquettes.essai', modele.id)">Essai avec un exemple</Bouton></template>
        <form class="grid items-start gap-6 xl:grid-cols-3" @submit.prevent="form.put(route('etiquettes.update', modele.id), { preserveScroll: true })">
            <div class="space-y-6 xl:col-span-2">
                <Carte titre="Dessin">
                    <div class="overflow-auto rounded-xl bg-secondary-100 p-6">
                        <div class="relative mx-auto bg-white font-[Arial] text-black shadow" :style="{ width: `${form.largeur * echelle}px`, height: `${form.hauteur * echelle}px` }" @pointermove="bouger" @pointerup="depart = null" @pointercancel="depart = null">
                            <div v-for="(e, i) in form.elements" :key="i" tabindex="0" role="button" :aria-label="`${elements[e.type]} ${remplir(e.texte)}`" class="absolute cursor-move touch-none select-none whitespace-pre-line leading-[1.12] outline-1" :class="i === choisi ? 'z-10 outline outline-primary-600' : 'outline-dashed outline-secondary-300'" :style="style(e)" @pointerdown="saisir(i, $event)" @focus="choisi = i" @keydown="fleches(i, $event)">
                                <div class="pointer-events-none h-full w-full overflow-hidden">
                                    <span v-if="e.type === 'texte'">{{ remplir(e.texte) }}</span>
                                    <div v-else-if="e.type === 'code128'" class="h-full w-full" style="background: repeating-linear-gradient(90deg, #000 0 2px, #fff 2px 3px, #000 3px 4px, #fff 4px 7px)"></div>
                                    <div v-else-if="e.type === 'qr'" class="grid h-full w-full place-items-center border-4 border-double border-black text-[10px]">QR</div>
                                    <img v-else-if="e.type === 'logo' && logo" :src="logo" alt="" class="h-full w-full object-contain">
                                    <div v-else-if="e.type === 'logo'" class="grid h-full w-full place-items-center bg-secondary-200 text-[10px]">Logo</div>
                                    <div v-else class="h-full w-full" :class="Math.min(e.largeur, e.hauteur) < 1 ? 'bg-black' : 'border border-black'"></div>
                                </div>
                                <span v-if="i === choisi" class="absolute -bottom-1.5 -right-1.5 h-3 w-3 cursor-nwse-resize touch-none rounded-sm bg-primary-600" @pointerdown.stop="saisir(i, $event, true)"></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2"><Bouton v-for="(nom, type) in elements" :key="type" variante="neutre" @click="ajouter(type)">+ {{ nom }}</Bouton></div>
                </Carte>
            </div>
            <div class="space-y-6">
                <Carte v-if="actuel" :titre="elements[actuel.type]">
                    <div class="grid grid-cols-2 gap-4">
                        <template v-if="['texte', 'code128', 'qr'].includes(actuel.type)">
                            <Champ id="texte" v-model="actuel.texte" class="col-span-2" type="textarea" label="Contenu" aide="Les mots entre accolades sont remplacés par les données du patient ou de l'article." />
                            <Champ id="inserer" class="col-span-2" type="select" label="Insérer une donnée" :model-value="null" :options="[{ value: null, label: 'Choisir' }, ...Object.entries(champs).map(([value, label]) => ({ value, label }))]" @update:model-value="inserer" />
                        </template>
                        <Champ id="x" v-model="actuel.x" type="number" step="0.1" min="0" label="Gauche (mm)" /><Champ id="y" v-model="actuel.y" type="number" step="0.1" min="0" label="Haut (mm)" />
                        <Champ id="l" v-model="actuel.largeur" type="number" step="0.1" min="0.2" label="Largeur (mm)" /><Champ id="h" v-model="actuel.hauteur" type="number" step="0.1" min="0.2" label="Hauteur (mm)" />
                        <template v-if="actuel.type === 'texte'">
                            <Champ id="taille" v-model="actuel.taille" type="number" step="0.5" min="4" max="72" label="Taille (points)" />
                            <Champ id="aligne" v-model="actuel.aligne" type="select" label="Alignement" :options="[{ value: 'gauche', label: 'Gauche' }, { value: 'centre', label: 'Centre' }, { value: 'droite', label: 'Droite' }]" />
                            <label class="col-span-2 flex items-center gap-2 text-sm text-secondary-700"><input v-model="actuel.gras" type="checkbox" class="rounded border-secondary-300 text-primary-600">Gras</label>
                        </template>
                        <Bouton class="col-span-2" variante="neutre" @click="retirer">Retirer cet élément</Bouton>
                    </div>
                </Carte>
                <Carte titre="Étiquette">
                    <div class="grid grid-cols-2 gap-4">
                        <Champ id="nom" v-model="form.nom" class="col-span-2" label="Nom du modèle" required :error="form.errors.nom" />
                        <Champ id="largeur" v-model="form.largeur" type="number" step="0.1" min="10" max="300" label="Largeur (mm)" required :error="form.errors.largeur" /><Champ id="hauteur" v-model="form.hauteur" type="number" step="0.1" min="8" max="300" label="Hauteur (mm)" required :error="form.errors.hauteur" />
                        <Champ id="copies" v-model="form.copies" type="number" min="1" max="50" label="Copies" required :error="form.errors.copies" />
                        <label class="flex items-center gap-2 pt-8 text-sm text-secondary-700"><input v-model="form.defaut" type="checkbox" class="rounded border-secondary-300 text-primary-600">Par défaut</label>
                    </div>
                    <p v-if="erreur" class="mt-3 text-sm text-danger-600">{{ erreur }}</p>
                    <div class="mt-5 flex flex-wrap justify-end gap-3"><Bouton variante="neutre" @click="restaurer">Dessin fourni</Bouton><Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton></div>
                </Carte>
            </div>
        </form>
    </PageModule>
</template>
