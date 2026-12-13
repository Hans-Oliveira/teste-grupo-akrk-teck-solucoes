<script setup>
import { RouterLink, useRouter } from 'vue-router';
import walletIcon from '../assets/wallet-icon.svg';
import { useAuthStore } from '../stores/auth';

const authStore = useAuthStore();
const router = useRouter();

async function handleLogout() {
  await authStore.logout();
  router.push({ name: 'login' });
}
</script>

<template>
  <header class="sticky top-0 z-20 border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-3 sm:h-16 sm:flex-nowrap sm:py-0">
      <RouterLink to="/" class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
        <img :src="walletIcon" alt="Carteira Digital" class="h-6 w-6" />
        <span>Carteira Digital</span>
      </RouterLink>

      <nav v-if="authStore.isAuthenticated" class="order-3 flex w-full items-center gap-1.5 overflow-x-auto sm:order-none sm:w-auto">
        <RouterLink
          to="/"
          class="whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
          exact-active-class="!bg-emerald-50 !font-semibold !text-emerald-700"
        >
          Dashboard
        </RouterLink>
        <RouterLink
          to="/operacoes"
          class="whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
          active-class="!bg-emerald-50 !font-semibold !text-emerald-700"
        >
          Depósito / Saque
        </RouterLink>
        <RouterLink
          to="/historico"
          class="whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
          active-class="!bg-emerald-50 !font-semibold !text-emerald-700"
        >
          Histórico
        </RouterLink>
      </nav>

      <div class="flex items-center gap-3">
        <span
          v-if="authStore.usingFallback"
          class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700"
          title="Conectado à API da VM"
        >
          API VM
        </span>

        <template v-if="authStore.isAuthenticated">
          <span class="hidden text-sm font-medium text-slate-600 sm:inline">
            {{ authStore.user?.name }}
          </span>
          <button
            type="button"
            class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
            @click="handleLogout"
          >
            Sair
          </button>
        </template>
      </div>
    </div>
  </header>
</template>
