<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;
const avatarInput = ref(null);

const form = useForm({
    name: user.name,
    email: user.email,
    avatar: null,
});

const previewAvatar = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.avatar = file;
        // The image preview will update after the form submits.
        // For an instant preview, we could use a FileReader, but submitting is fine.
        form.post(route('profile.update'), {
            preserveScroll: true,
            onSuccess: () => {
                form.avatar = null;
                if (avatarInput.value) avatarInput.value.value = '';
            },
        });
    }
};

const removeAvatar = () => {
    router.delete(route('profile.avatar.destroy'), {
        preserveScroll: true,
    });
};

const submitForm = () => {
    // We only post the name (email is readonly).
    // Avatar is handled via post when file is selected.
    form.post(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Profile Information
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Update your account's profile information and email address.
            </p>
        </header>

        <form
            @submit.prevent="submitForm"
            class="mt-6 space-y-6"
        >
            <div>
                <InputLabel for="avatar" value="Photo de profil" />

                <div class="mt-2 flex items-center gap-x-3">
                    <img 
                        v-if="user.avatar_url" 
                        :src="user.avatar_url" 
                        class="h-16 w-16 rounded-full object-cover shadow-sm ring-1 ring-secondary-200" 
                        alt="Avatar"
                    >
                    <div v-else class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-100 text-primary-600 shadow-sm ring-1 ring-secondary-200">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>

                    <div class="flex flex-col gap-2">
                        <input
                            type="file"
                            id="avatar"
                            ref="avatarInput"
                            class="hidden"
                            accept="image/*"
                            @change="previewAvatar"
                        >
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="$refs.avatarInput.click()"
                                class="rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-secondary-900 shadow-sm ring-1 ring-inset ring-secondary-300 hover:bg-secondary-50"
                            >
                                Changer
                            </button>
                            <button
                                v-if="user.avatar_url"
                                type="button"
                                @click="removeAvatar"
                                class="rounded-lg bg-red-50 px-3 py-1.5 text-sm font-semibold text-red-600 shadow-sm ring-1 ring-inset ring-red-200 hover:bg-red-100"
                            >
                                Supprimer
                            </button>
                        </div>
                    </div>
                </div>
                <InputError class="mt-2" :message="form.errors.avatar" />
            </div>

            <div>
                <InputLabel for="name" value="Name" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full bg-secondary-50 text-secondary-500 cursor-not-allowed"
                    v-model="form.email"
                    required
                    readonly
                    autocomplete="username"
                />
                <p class="mt-1 text-xs text-secondary-500">L'adresse e-mail ne peut pas être modifiée.</p>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800 dark:text-gray-200">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:text-gray-400 dark:hover:text-gray-100 dark:focus:ring-offset-gray-800"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600 dark:text-green-400"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600 dark:text-gray-400"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
