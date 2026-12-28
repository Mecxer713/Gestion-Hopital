<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { peut } from '@/droits';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import ChampsLibres from '@/Components/ChampsLibres.vue';

defineProps({ form: Object, champs: { type: Array, default: () => [] }, groupesSanguins: Array, entreprises: { type: Array, default: () => [] }, annuler: String });
defineEmits(['envoyer']);

const soignant = peut('ANTECEDENTS:UPDATE');
</script>

<template>
    <form class="space-y-6" @submit.prevent="$emit('envoyer')">
        <Carte titre="Identité">
            <div class="grid gap-5 sm:grid-cols-2">
                <Champ id="nom_pat" v-model="form.nom_pat" class="sm:col-span-2" label="Nom complet" required :error="form.errors.nom_pat" />
                <Champ id="date_naissance" v-model="form.date_naissance" type="date" label="Date de naissance" :error="form.errors.date_naissance" />
                <Champ id="age_pat" v-model="form.age_pat" type="number" min="0" max="150" label="Âge" :disabled="!!form.date_naissance" :required="!form.date_naissance" aide="À remplir seulement si la date de naissance est inconnue." :error="form.errors.age_pat" />
                <Champ id="sexe" v-model="form.sexe" type="select" label="Sexe" :options="[{ value: null, label: 'Non précisé' }, { value: 'F', label: 'Féminin' }, { value: 'M', label: 'Masculin' }]" :error="form.errors.sexe" />
                <Champ id="tel_pat" v-model="form.tel_pat" type="tel" label="Téléphone" required placeholder="+243..." :error="form.errors.tel_pat" />
                <Champ id="email" v-model="form.email" type="email" label="E-mail" placeholder="Facultatif" :error="form.errors.email" />
                <Champ id="ins" v-model="form.ins" label="Identifiant national de santé" placeholder="Si le patient en a un" :error="form.errors.ins" />
                <Champ v-if="form.ins" id="ins_verifie_le" v-model="form.ins_verifie_le" type="date" label="Vérifié sur sa pièce le" aide="Laissez vide si la pièce n'a pas été vue." :error="form.errors.ins_verifie_le" />
                <Champ id="adresse_pat" v-model="form.adresse_pat" label="Adresse" required :error="form.errors.adresse_pat" />
            </div>
        </Carte>

        <Carte v-if="soignant" titre="Informations médicales" aide="Visibles seulement par le personnel soignant.">
            <div class="grid gap-5 sm:grid-cols-2">
                <Champ id="groupe_sanguin" v-model="form.groupe_sanguin" type="select" label="Groupe sanguin" :options="[{ value: null, label: 'Inconnu' }, ...groupesSanguins]" :error="form.errors.groupe_sanguin" />
                <Champ id="allergies" v-model="form.allergies" type="textarea" class="sm:col-span-2" label="Allergies" placeholder="Une par ligne, ex. : pénicilline" aide="Comparées au nom des médicaments lors de la prescription." :error="form.errors.allergies" />
                <Champ id="antecedents" v-model="form.antecedents" type="textarea" class="sm:col-span-2" label="Antécédents" :error="form.errors.antecedents" />
            </div>
        </Carte>

        <Carte titre="Personne à prévenir et prise en charge">
            <div class="grid gap-5 sm:grid-cols-2">
                <Champ id="contact_urgence_nom" v-model="form.contact_urgence_nom" label="Nom de la personne à prévenir" :error="form.errors.contact_urgence_nom" />
                <Champ id="contact_urgence_tel" v-model="form.contact_urgence_tel" type="tel" label="Son téléphone" :error="form.errors.contact_urgence_tel" />
                <Champ id="type_pat" v-model="form.type_pat" type="select" label="Catégorie" :options="['Privé', 'Abonné']" :error="form.errors.type_pat" />
                <Champ v-if="form.type_pat === 'Abonné'" id="entreprise_id" v-model="form.entreprise_id" type="select" label="Entreprise" :options="[{ value: null, label: 'Choisir une entreprise' }, ...entreprises.map((e) => ({ value: e.id, label: e.nom_entrep }))]" :error="form.errors.entreprise_id" />
            </div>
        </Carte>

        <Carte v-if="champs.length" titre="Informations complémentaires"><ChampsLibres v-model="form.complement" :champs="champs" :erreurs="form.errors" racine="complement" /></Carte>

        <div class="flex justify-end gap-3">
            <Bouton variante="neutre" :href="annuler">Annuler</Bouton>
            <Bouton type="submit" :disabled="form.processing">Enregistrer</Bouton>
        </div>
    </form>
</template>
