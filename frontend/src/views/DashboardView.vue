<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { walletService } from '../services/walletService';
import { useWalletStore } from '../stores/wallet';
import { formatCurrency, formatDateTime } from '../utils/formatters';

const walletStore = useWalletStore();

const selectedPeriod = ref('month');
const periodDeposits = ref('0.00');
const periodWithdrawals = ref('0.00');
const periodLoading = ref(false);

const periodOptions = [
  { value: 'month', label: 'Mês atual' },
  { value: '15', label: 'Últimos 15 dias' },
  { value: '30', label: 'Últimos 30 dias' },
  { value: '60', label: 'Últimos 60 dias' },
  { value: '90', label: 'Últimos 90 dias' },
];

const periodSuffix = computed(() => {
  if (selectedPeriod.value === 'month') return 'no Mês';
  return `(${selectedPeriod.value} dias)`;
});

const displayedDeposits = computed(() =>
  selectedPeriod.value === 'month' ? walletStore.monthlyDeposits : periodDeposits.value
);

const displayedWithdrawals = computed(() =>
  selectedPeriod.value === 'month' ? walletStore.monthlyWithdrawals : periodWithdrawals.value
);

function formatLocalDate(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

async function handlePeriodChange() {
  if (selectedPeriod.value === 'month') {
    return;
  }

  periodLoading.value = true;
  try {
    const days = Number(selectedPeriod.value);
    const endDate = new Date();
    const startDate = new Date();
    startDate.setDate(endDate.getDate() - days);

    const baseParams = {
      start_date: formatLocalDate(startDate),
      end_date: formatLocalDate(endDate),
      per_page: 100,
    };

    let page = 1;
    let lastPage = 1;
    let totalCredit = 0;
    let totalDebit = 0;

    do {
      const response = await walletService.getTransactions({ ...baseParams, page });
      const items = response.data || [];

      for (const tx of items) {
        const val = Number(tx.amount || 0);
        if (tx.type === 'credit') totalCredit += val;
        if (tx.type === 'debit') totalDebit += val;
      }

      lastPage = response.last_page || 1;
      page += 1;
    } while (page <= lastPage);

    periodDeposits.value = totalCredit.toFixed(2);
    periodWithdrawals.value = totalDebit.toFixed(2);
  } finally {
    periodLoading.value = false;
  }
}

onMounted(() => {
  walletStore.fetchDashboard();
});
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
        <p class="text-sm text-slate-500">Resumo da sua carteira e movimentações recentes</p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <select
          v-model="selectedPeriod"
          aria-label="Período do resumo"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
          @change="handlePeriodChange"
        >
          <option v-for="option in periodOptions" :key="option.value" :value="option.value">
            {{ option.label }}
          </option>
        </select>

        <RouterLink
          to="/operacoes"
          class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-600"
        >
          Depositar / Sacar
        </RouterLink>
      </div>
    </div>

    <div
      v-if="walletStore.error"
      class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ walletStore.error }}
    </div>

    <!-- Cards de resumo -->
    <div class="grid gap-4 sm:grid-cols-3">
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-sm font-medium text-slate-500">Saldo Atual</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">
          {{ formatCurrency(walletStore.balance) }}
        </p>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-sm font-medium text-slate-500">Depositado {{ periodSuffix }}</p>
        <p class="mt-2 text-3xl font-bold text-emerald-600">
          + {{ formatCurrency(displayedDeposits) }}
        </p>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <p class="text-sm font-medium text-slate-500">Sacado {{ periodSuffix }}</p>
        <p class="mt-2 text-3xl font-bold text-red-600">
          - {{ formatCurrency(displayedWithdrawals) }}
        </p>
      </div>
    </div>

    <!-- Últimas 5 transações -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
      <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
        <h2 class="text-base font-semibold text-slate-900">Últimas 5 Transações</h2>
        <RouterLink
          to="/historico"
          class="text-sm font-semibold text-emerald-600 hover:text-emerald-700"
        >
          Ver histórico completo →
        </RouterLink>
      </div>

      <div v-if="walletStore.loading" class="p-6 text-center text-sm text-slate-500">
        Carregando movimentações...
      </div>

      <div
        v-else-if="walletStore.recentTransactions.length === 0"
        class="p-6 text-center text-sm text-slate-500"
      >
        Nenhuma transação registrada ainda.
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
            <tr>
              <th class="px-6 py-3">Data/Hora</th>
              <th class="px-6 py-3">Tipo</th>
              <th class="px-6 py-3">Descrição</th>
              <th class="px-6 py-3 text-right">Valor</th>
              <th class="px-6 py-3 text-right">Saldo Após</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="tx in walletStore.recentTransactions"
              :key="tx.id"
              class="hover:bg-slate-50/60"
            >
              <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">
                {{ formatDateTime(tx.created_at) }}
              </td>
              <td class="whitespace-nowrap px-6 py-3.5">
                <span
                  class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="
                    tx.type === 'credit'
                      ? 'bg-emerald-50 text-emerald-700'
                      : 'bg-red-50 text-red-700'
                  "
                >
                  {{ tx.type === 'credit' ? 'Crédito' : 'Débito' }}
                </span>
              </td>
              <td class="px-6 py-3.5 text-slate-700">
                {{ tx.description || '-' }}
              </td>
              <td
                class="whitespace-nowrap px-6 py-3.5 text-right font-semibold"
                :class="tx.type === 'credit' ? 'text-emerald-600' : 'text-red-600'"
              >
                {{ tx.type === 'credit' ? '+' : '-' }} {{ formatCurrency(tx.amount) }}
              </td>
              <td class="whitespace-nowrap px-6 py-3.5 text-right font-medium text-slate-900">
                {{ formatCurrency(tx.balance_after) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
