<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import { X, Calendar, Clock, User, FileText, MapPin, AlignLeft, CheckCircle, Trash2 } from 'lucide-vue-next';
import axios from 'axios';

const props = defineProps({
    show: { type: Boolean, default: false },
    event: { type: Object, default: null }, // null = create, object = edit
    initialDate: { type: String, default: null },
    patients: { type: Array, required: true },
    medecins: { type: Array, required: true },
    statuts: { type: Array, required: true },
});

const emit = defineEmits(['close', 'saved', 'deleted']);

const form = useForm({
    id: null,
    patient_id: '',
    medecin_id: '',
    date_heure: '',
    date_heure_fin: '',
    motif: '',
    type_consultation: '',
    salle: '',
    notes: '',
    statut: 'Planifié',
});

// Initialize form when modal opens
watch(() => props.show, (isOpen) => {
    if (isOpen) {
        if (props.event) {
            // Edit mode
            form.id = props.event.id;
            form.patient_id = props.event.patient_id;
            form.medecin_id = props.event.medecin_id;
            form.date_heure = props.event.date_heure;
            form.date_heure_fin = props.event.date_heure_fin || '';
            form.motif = props.event.motif || '';
            form.type_consultation = props.event.type_consultation || '';
            form.salle = props.event.salle || '';
            form.notes = props.event.notes || '';
            form.statut = props.event.statut;
        } else {
            // Create mode
            form.reset();
            form.id = null;
            if (props.initialDate) {
                // Ensure correct datetime-local format
                const d = new Date(props.initialDate);
                const tzOffset = (new Date()).getTimezoneOffset() * 60000;
                const localISOTime = (new Date(d - tzOffset)).toISOString().slice(0, 16);
                form.date_heure = localISOTime;
                
                const endD = new Date(d.getTime() + 30 * 60000); // +30 mins
                form.date_heure_fin = (new Date(endD - tzOffset)).toISOString().slice(0, 16);
            }
        }
    } else {
        form.reset();
        form.clearErrors();
    }
});

const submit = async () => {
    try {
        if (form.id) {
            await axios.put(route('rendezvous.update', form.id), form.data());
        } else {
            await axios.post(route('rendezvous.store'), form.data());
        }
        emit('saved');
        close();
    } catch (e) {
        if (e.response && e.response.status === 422) {
            Object.keys(e.response.data.errors).forEach(key => {
                form.setError(key, e.response.data.errors[key][0]);
            });
        }
    }
};

const deleteEvent = async () => {
    if (!form.id) return;
    if (confirm('Voulez-vous vraiment supprimer ce rendez-vous ?')) {
        try {
            await axios.delete(route('rendezvous.destroy', form.id));
            emit('deleted');
            close();
        } catch (e) {
            console.error(e);
        }
    }
};

const markArrived = async () => {
    if (!form.id) return;
    try {
        await axios.post(route('rendezvous.arrive', form.id));
        emit('saved');
        close();
    } catch (e) {
        console.error(e);
    }
};

const close = () => {
    emit('close');
};
</script>

<template>
    <Modal :show="show" @close="close" maxWidth="2xl">
        <div class="flex flex-col h-full max-h-[90vh]">
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-secondary-200 bg-secondary-50 shrink-0">
                <h2 class="text-lg font-bold text-secondary-900 flex items-center gap-2">
                    <Calendar class="w-5 h-5 text-primary-600" />
                    {{ form.id ? 'Modifier le rendez-vous' : 'Nouveau rendez-vous' }}
                </h2>
                <div class="flex items-center gap-2">
                    <button v-if="form.id" type="button" @click="deleteEvent" class="p-2 text-danger-500 hover:bg-danger-50 rounded-lg transition-colors" title="Supprimer">
                        <Trash2 class="w-4 h-4" />
                    </button>
                    <button @click="close" class="p-2 text-secondary-400 hover:bg-secondary-200 hover:text-secondary-600 rounded-lg transition-colors">
                        <X class="w-5 h-5" />
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="p-6 overflow-y-auto">
                <form @submit.prevent="submit" class="space-y-5">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Patient -->
                        <div>
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Patient *</label>
                            <div class="relative">
                                <User class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                                <select v-model="form.patient_id" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5 bg-white" required>
                                    <option value="" disabled>Sélectionner un patient</option>
                                    <option v-for="p in patients" :key="p.id" :value="p.id">{{ p.nom_pat }}</option>
                                </select>
                            </div>
                            <p v-if="form.errors.patient_id" class="text-xs text-danger-500 mt-1">{{ form.errors.patient_id }}</p>
                        </div>

                        <!-- Médecin -->
                        <div>
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Médecin *</label>
                            <div class="relative">
                                <User class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                                <select v-model="form.medecin_id" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5 bg-white" required>
                                    <option value="" disabled>Sélectionner un médecin</option>
                                    <option v-for="m in medecins" :key="m.id" :value="m.id">Dr. {{ m.name }}</option>
                                </select>
                            </div>
                            <p v-if="form.errors.medecin_id" class="text-xs text-danger-500 mt-1">{{ form.errors.medecin_id }}</p>
                        </div>

                        <!-- Date début -->
                        <div>
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Début *</label>
                            <div class="relative">
                                <Clock class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                                <input v-model="form.date_heure" type="datetime-local" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5" required />
                            </div>
                            <p v-if="form.errors.date_heure" class="text-xs text-danger-500 mt-1">{{ form.errors.date_heure }}</p>
                        </div>

                        <!-- Date fin -->
                        <div>
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Fin</label>
                            <div class="relative">
                                <Clock class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                                <input v-model="form.date_heure_fin" type="datetime-local" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5" />
                            </div>
                            <p v-if="form.errors.date_heure_fin" class="text-xs text-danger-500 mt-1">{{ form.errors.date_heure_fin }}</p>
                        </div>

                        <!-- Statut -->
                        <div>
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Statut *</label>
                            <select v-model="form.statut" class="w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm px-4 py-2.5 bg-white" required>
                                <option v-for="s in statuts" :key="s" :value="s">{{ s }}</option>
                            </select>
                            <p v-if="form.errors.statut" class="text-xs text-danger-500 mt-1">{{ form.errors.statut }}</p>
                        </div>

                        <!-- Type consultation -->
                        <div>
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Type de consultation</label>
                            <input v-model="form.type_consultation" type="text" class="w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5" placeholder="Ex: Consultation initiale, Suivi..." />
                            <p v-if="form.errors.type_consultation" class="text-xs text-danger-500 mt-1">{{ form.errors.type_consultation }}</p>
                        </div>
                        
                        <!-- Motif -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Motif principal *</label>
                            <div class="relative">
                                <FileText class="absolute left-3 top-3 w-4 h-4 text-secondary-400" />
                                <input v-model="form.motif" type="text" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5" placeholder="Motif de la visite" required />
                            </div>
                            <p v-if="form.errors.motif" class="text-xs text-danger-500 mt-1">{{ form.errors.motif }}</p>
                        </div>

                        <!-- Salle -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Salle (Optionnel)</label>
                            <div class="relative">
                                <MapPin class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                                <input v-model="form.salle" type="text" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5" placeholder="Bureau 1, Salle A..." />
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-secondary-700 mb-1">Notes internes</label>
                            <div class="relative">
                                <AlignLeft class="absolute left-3 top-3 w-4 h-4 text-secondary-400" />
                                <textarea v-model="form.notes" rows="3" class="pl-9 w-full rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-2.5 resize-none" placeholder="Remarques éventuelles..."></textarea>
                            </div>
                        </div>
                    </div>

                </form>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 border-t border-secondary-200 bg-secondary-50 flex items-center justify-end gap-3 shrink-0 rounded-b-lg">
                <button type="button" @click="close" class="px-4 py-2 text-sm font-medium text-secondary-700 bg-white border border-secondary-300 rounded-xl hover:bg-secondary-50 transition-colors shadow-sm">
                    Annuler
                </button>
                <button v-if="form.id && form.statut !== 'En cours' && form.statut !== 'Terminé'" type="button" @click="markArrived" class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white bg-success-600 rounded-xl hover:bg-success-700 transition-colors shadow-sm">
                    <CheckCircle class="w-4 h-4" />
                    Marquer Arrivé
                </button>
                <button type="button" @click="submit" :disabled="form.processing" class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white bg-primary-600 rounded-xl hover:bg-primary-700 transition-colors shadow-sm disabled:opacity-50">
                    <CheckCircle class="w-4 h-4" />
                    {{ form.id ? 'Mettre à jour' : 'Enregistrer' }}
                </button>
            </div>
        </div>
    </Modal>
</template>
