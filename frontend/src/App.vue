<script setup>
import { RouterView } from 'vue-router';
import LoadingModal from './components/LoadingModal.vue';
import Navbar from './components/Navbar.vue';
import { useAuthStore } from './stores/auth';
import { useUiStore } from './stores/ui';

const authStore = useAuthStore();
const uiStore = useUiStore();
</script>

<!-- modal de loading -->
<template>
  <LoadingModal v-if="uiStore.isLoading" />
  <Navbar v-if="authStore.isAuthenticated" />
  <main v-if="authStore.isAuthenticated" class="mx-auto max-w-6xl px-5 py-7 pb-12">
    <RouterView />
  </main>
  <RouterView v-else />
</template>
