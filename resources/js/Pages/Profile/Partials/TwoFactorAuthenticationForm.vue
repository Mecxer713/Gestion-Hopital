<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import axios from 'axios';
import { ShieldCheck, ShieldAlert, Key } from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth.user);
const enabling = ref(false);
const confirming = ref(false);
// « confirming » : clé générée, en attente du premier code.
const twoFactorEnabled = computed(() => user.value?.two_factor_enabled || confirming.value);
const disabling = ref(false);
const qrCode = ref(null);
const recoveryCodes = ref([]);

const confirmationForm = useForm({
    code: '',
});

const enableTwoFactorAuthentication = () => {
    enabling.value = true;
    router.post('/user/two-factor-authentication', {}, {
        preserveScroll: true,
        onSuccess: () => Promise.all([
            showQrCode(),
            showRecoveryCodes(),
        ]).then(() => {
            confirming.value = true;
        }),
        onFinish: () => {
            enabling.value = false;
        },
    });
};

const showQrCode = () => {
    return axios.get('/user/two-factor-qr-code').then(response => {
        qrCode.value = response.data.svg;
    });
};

const showRecoveryCodes = () => {
    return axios.get('/user/two-factor-recovery-codes').then(response => {
        recoveryCodes.value = response.data;
    });
};

const confirmTwoFactorAuthentication = () => {
    confirmationForm.post('/user/confirmed-two-factor-authentication', {
        errorBag: 'confirmTwoFactorAuthentication',
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            confirming.value = false;
            qrCode.value = null;
        },
    });
};

const disableTwoFactorAuthentication = () => {
    disabling.value = true;
    router.delete('/user/two-factor-authentication', {
        preserveScroll: true,
        onSuccess: () => {
            disabling.value = false;
            confirming.value = false;
            qrCode.value = null;
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-secondary-900 flex items-center gap-2">
                <ShieldCheck v-if="twoFactorEnabled && !confirming" class="w-5 h-5 text-success-500" />
                <ShieldAlert v-else class="w-5 h-5 text-warning-500" />
                Authentification à deux facteurs
            </h2>
            <p class="mt-1 text-sm text-secondary-600">
                Ajoutez une sécurité supplémentaire à votre compte en utilisant une authentification à deux facteurs.
            </p>
        </header>

        <div class="mt-6">
            <h3 v-if="twoFactorEnabled && !confirming" class="text-lg font-medium text-secondary-900">
                L'authentification à deux facteurs est activée.
            </h3>
            <h3 v-else-if="twoFactorEnabled && confirming" class="text-lg font-medium text-secondary-900">
                Terminez l'activation de l'authentification à deux facteurs.
            </h3>
            <h3 v-else class="text-lg font-medium text-secondary-900">
                L'authentification à deux facteurs n'est pas activée.
            </h3>

            <div class="mt-3 max-w-xl text-sm text-secondary-600">
                <p>
                    Lorsque l'authentification à deux facteurs est activée, vous serez invité à entrer un jeton sécurisé aléatoire lors de l'authentification. Vous pouvez récupérer ce jeton via l'application Google Authenticator sur votre téléphone.
                </p>
            </div>

            <div v-if="twoFactorEnabled">
                <div v-if="qrCode">
                    <div class="mt-4 max-w-xl text-sm text-secondary-600">
                        <p v-if="confirming" class="font-semibold">
                            Pour terminer l'activation de l'authentification à deux facteurs, scannez le code QR suivant à l'aide de l'application d'authentification de votre téléphone ou entrez la clé de configuration et fournissez le code OTP généré.
                        </p>
                        <p v-else>
                            L'authentification à deux facteurs est maintenant activée. Scannez le code QR suivant à l'aide de l'application d'authentification de votre téléphone ou entrez la clé de configuration.
                        </p>
                    </div>

                    <div class="mt-4 p-2 inline-block bg-white border border-secondary-200 rounded-lg" v-html="qrCode" />

                    <div v-if="confirming" class="mt-4">
                        <form @submit.prevent="confirmTwoFactorAuthentication">
                            <label for="code" class="block text-sm font-medium text-secondary-700">Code de vérification</label>
                            <input
                                id="code"
                                v-model="confirmationForm.code"
                                type="text"
                                inputmode="numeric"
                                autofocus
                                autocomplete="one-time-code"
                                class="mt-1 block w-1/2 rounded-xl border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm py-2.5"
                                required
                            />
                            <p v-if="confirmationForm.errors.code" class="mt-2 text-sm text-danger-600">
                                {{ confirmationForm.errors.code }}
                            </p>
                            <button
                                type="submit"
                                :disabled="confirmationForm.processing"
                                class="mt-3 inline-flex items-center px-4 py-2 bg-primary-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-700 disabled:opacity-50"
                            >
                                Confirmer
                            </button>
                        </form>
                    </div>
                </div>

                <div v-if="recoveryCodes.length > 0 && !confirming" class="mt-6">
                    <div class="max-w-xl text-sm text-secondary-600">
                        <p class="font-semibold">
                            Conservez ces codes de récupération dans un gestionnaire de mots de passe sécurisé. Ils peuvent être utilisés pour récupérer l'accès à votre compte si votre appareil d'authentification à deux facteurs est perdu.
                        </p>
                    </div>

                    <div class="mt-4 px-4 py-4 font-mono text-sm bg-secondary-100 rounded-lg border border-secondary-200 w-max">
                        <div v-for="code in recoveryCodes" :key="code">
                            {{ code }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <div v-if="!twoFactorEnabled">
                    <button
                        type="button"
                        @click="enableTwoFactorAuthentication"
                        :disabled="enabling"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-secondary-800 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-secondary-700 transition disabled:opacity-50"
                    >
                        Activer
                    </button>
                </div>
                <div v-else>
                    <button
                        type="button"
                        @click="disableTwoFactorAuthentication"
                        :disabled="disabling"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-danger-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-danger-500 transition disabled:opacity-50"
                    >
                        Désactiver
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
