<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';

const props = defineProps({
    user: Object,
});

const searchQuery = ref('');
const submitSearch = () => {
    if (searchQuery.value.trim()) {
        router.get(route('search'), { q: searchQuery.value });
    }
};


</script>

<template>
    <header class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-x-4 border-b border-secondary-200 bg-white/80 backdrop-blur-md px-4 shadow-sm sm:gap-x-6 sm:px-6 lg:px-8">
        <div class="flex flex-1 gap-x-4 self-stretch lg:gap-x-6">
            <!-- Search -->
            <form class="relative flex flex-1" @submit.prevent="submitSearch">
                <label for="search-field" class="sr-only">Search</label>
                <div class="pointer-events-none absolute inset-y-0 left-0 h-full w-5 text-secondary-400 flex items-center">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                </div>
                <input v-model="searchQuery" id="search-field" class="block h-full w-full border-0 py-0 pl-8 pr-0 text-secondary-900 placeholder:text-secondary-400 focus:ring-0 sm:text-sm bg-transparent" placeholder="Rechercher patients, fiches, agents..." type="search" name="search" />
            </form>
            
            <div class="flex items-center gap-x-4 lg:gap-x-6">
                <!-- Notifications -->
                <button type="button" class="-m-2.5 p-2.5 text-secondary-400 hover:text-secondary-500 transition-colors">
                    <span class="sr-only">View notifications</span>
                    <div class="relative">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                        <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                    </div>
                </button>

                <!-- Separator -->
                <div class="hidden lg:block lg:h-6 lg:w-px lg:bg-secondary-200" aria-hidden="true"></div>

                <!-- Profile dropdown -->
                <Dropdown align="right" width="48">
                    <template #trigger>
                        <button type="button" class="flex items-center p-1.5 rounded-full hover:bg-secondary-50 transition-colors">
                            <span class="sr-only">Open user menu</span>
                            <div class="h-8 w-8 rounded-full bg-primary-100 flex items-center justify-center text-primary-600 font-bold text-sm">
                                {{ user.name.charAt(0) }}
                            </div>
                            <span class="hidden lg:flex lg:items-center">
                                <span class="ml-3 text-sm font-semibold leading-6 text-secondary-900" aria-hidden="true">{{ user.name }}</span>
                                <svg class="ml-2 h-5 w-5 text-secondary-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </button>
                    </template>

                    <template #content>
                        <DropdownLink :href="route('profile.edit')">
                            Profile
                        </DropdownLink>
                        <DropdownLink :href="route('logout')" method="post" as="button">
                            Log Out
                        </DropdownLink>
                    </template>
                </Dropdown>
            </div>
        </div>
    </header>
</template>
