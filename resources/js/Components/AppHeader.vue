<script setup>
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Bell, Search, Menu, LogOut, User } from 'lucide-vue-next';

const props = defineProps({
    user: Object,
});

const dropdownOpen = ref(false);
</script>

<template>
  <header
    class="sticky top-0 z-40 flex w-full bg-white border-b border-secondary-200 shadow-sm dark:bg-gray-900 dark:border-gray-800"
  >
    <div class="flex flex-grow items-center justify-between px-4 py-4 shadow-2 md:px-6 2xl:px-11">
      <div class="flex items-center gap-2 sm:gap-4 lg:hidden">
        <!-- Hamburger Toggle BTN -->
        <button
          class="z-50 block rounded-sm border border-secondary-200 bg-white p-1.5 shadow-sm lg:hidden"
        >
          <Menu class="w-5 h-5 text-secondary-600" />
        </button>
        
        <Link class="block flex-shrink-0 lg:hidden" :href="route('dashboard')">
          <div class="h-8 w-8 bg-primary-600 text-white rounded-lg flex items-center justify-center font-bold shadow-medical">
            M
          </div>
        </Link>
      </div>

      <div class="hidden sm:block">
        <form action="https://formbold.com/s/unique_form_id" method="POST">
          <div class="relative">
            <button class="absolute left-0 top-1/2 -translate-y-1/2 text-secondary-400">
              <Search class="w-5 h-5" />
            </button>

            <input
              type="text"
              placeholder="Type to search..."
              class="w-full bg-transparent pl-9 pr-4 text-secondary-900 font-medium focus:outline-none border-none focus:ring-0 xl:w-125"
            />
          </div>
        </form>
      </div>

      <div class="flex items-center gap-3 2xsm:gap-7">
        <ul class="flex items-center gap-2 2xsm:gap-4">
          <!-- Notification Menu Area -->
          <li class="relative">
            <button
              class="relative flex h-10 w-10 items-center justify-center rounded-full bg-secondary-50 text-secondary-500 hover:bg-secondary-100 transition-colors"
            >
              <span
                class="absolute -top-0.5 right-0 z-1 h-2.5 w-2.5 rounded-full bg-danger-500 inline-block ring-2 ring-white"
              ></span>
              <Bell class="w-5 h-5" />
            </button>
          </li>
        </ul>

        <!-- User Area -->
        <div class="relative">
          <button
            class="flex items-center gap-4"
            @click="dropdownOpen = !dropdownOpen"
          >
            <span class="hidden text-right lg:block">
              <span class="block text-sm font-semibold text-secondary-900 dark:text-white"
                >{{ user?.name }}</span
              >
              <span class="block text-xs font-medium text-secondary-500">{{ user?.roles?.[0] || 'Utilisateur' }}</span>
            </span>

            <span class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center text-primary-600 font-bold overflow-hidden ring-2 ring-white shadow-sm">
                {{ user?.name?.charAt(0) || 'U' }}
            </span>
          </button>

          <!-- Dropdown -->
          <div
            v-if="dropdownOpen"
            class="absolute right-0 mt-4 flex w-62.5 flex-col rounded-xl border border-secondary-200 bg-white shadow-soft dark:border-gray-800 dark:bg-gray-900 min-w-[200px]"
          >
            <ul class="flex flex-col gap-5 border-b border-secondary-200 px-6 py-5">
              <li>
                <Link
                  :href="route('profile.edit')"
                  class="flex items-center gap-3.5 text-sm font-medium duration-300 ease-in-out hover:text-primary-600 lg:text-base text-secondary-600"
                >
                  <User class="w-5 h-5" />
                  Mon Profil
                </Link>
              </li>
            </ul>
            <div class="p-4">
                <Link
                  :href="route('logout')"
                  method="post"
                  as="button"
                  class="flex w-full items-center gap-3.5 rounded-lg px-4 py-2 text-sm font-medium duration-300 ease-in-out hover:bg-danger-50 hover:text-danger-600 text-secondary-600"
                >
                  <LogOut class="w-5 h-5" />
                  Déconnexion
                </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>
</template>
