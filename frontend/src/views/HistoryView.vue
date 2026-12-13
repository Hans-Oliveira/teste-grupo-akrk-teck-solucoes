<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useWalletStore } from '../stores/wallet';
import { formatCurrency, formatDateTime } from '../utils/formatters';

const walletStore = useWalletStore();

const filters = reactive({
  type: '',
  start_date: '',
  end_date: '',
  per_page: 5,
});

const dateError = ref('');

async function loadTransactions(page = 1) {
  dateError.value = '';

  if (filters.start_date && filters.end_date && filters.end_date < filters.start_date) {
    dateError.value = 'A data final deve ser igual ou posterior à data inicial.';
    return;
  }

  await walletStore.fetchTransactions({
    type: filters.type,
    start_date: filters.start_date,
    end_date: filters.end_date,
    per_page: filters.per_page,
    page,
  });
}

function handleFilter() {
  loadTransactions(1);
}

function handleClear() {
  filters.type = '';
  filters.start_date = '';
  filters.end_date = '';
  dateError.value = '';
  loadTransactions(1);
}

onMounted(() => {
  loadTransactions(1);
});
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Histórico de Transações</h1>
      <p class="text-sm text-slate-500">Consulte e filtre todas as movimentações da sua carteira</p>
    </div>

    <!-- Barra de filtros -->
    <form
      class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
      @submit.prevent="handleFilter"
    >
      <div class="grid gap-4 sm:grid-cols-4 sm:items-end">
        <div>
          <label for="filter-type" class="mb-1.5 block text-sm font-medium text-slate-700">
            Tipo
          </label>
          <select
            id="filter-type"
            v-model="filters.type"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
          >
            <option value="">Todos</option>
            <option value="credit">Crédito</option>
            <option value="debit">Débito</option>
          </select>
        </div>

        <div>
          <label for="filter-start" class="mb-1.5 block text-sm font-medium text-slate-700">
            Data inicial
          </label>
          <input
            id="filter-start"
            v-model="filters.start_date"
            type="date"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
          />
        </div>

        <div>
          <label for="filter-end" class="mb-1.5 block text-sm font-medium text-slate-700">
            Data final
          </label>
          <input
            id="filter-end"
            v-model="filters.end_date"
            type="date"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
          />
        </div>

        <div class="flex gap-2">
          <button
            type="submit"
            :disabled="walletStore.loading"
            class="flex-1 cursor-pointer rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-600 disabled:opacity-60"
          >
            Filtrar
          </button>
          <button
            type="button"
            :disabled="walletStore.loading"
            class="cursor-pointer rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-60"
            @click="handleClear"
          >
            Limpar
          </button>
        </div>
      </div>

      <p v-if="dateError" class="mt-3 text-xs font-medium text-red-600">
        {{ dateError }}
      </p>
    </form>

    <div
      v-if="walletStore.error"
      class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ walletStore.error }}
    </div>

    <!-- Tabela transações -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
      <div v-if="walletStore.loading" class="p-6 text-center text-sm text-slate-500">
        Carregando transações...
      </div>

      <div
        v-else-if="walletStore.transactions.length === 0"
        class="p-6 text-center text-sm text-slate-500"
      >
        Nenhuma transação encontrada para os filtros selecionados.
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
            <tr>
              <th class="px-6 py-3">Data/Hora</th>
              <th class="px-6 py-3">Tipo</th>
              <th class="px-6 py-3">Descrição</th>
              <th class="px-6 py-3 text-right">Valor</th>
              <th class="px-6 py-3 text-right">Saldo Após a Operação</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="tx in walletStore.transactions"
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

      <!-- Paginação -->
      <div
        v-if="walletStore.pagination.total > 0"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-6 py-4 text-sm text-slate-600"
      >
        <div class="flex flex-wrap items-center gap-3">
          <span>
            Página <strong>{{ walletStore.pagination.current_page }}</strong> de
            <strong>{{ walletStore.pagination.last_page }}</strong>
            ({{ walletStore.pagination.total }} registros)
          </span>

          <label class="flex items-center gap-1.5 text-xs text-slate-500">
            <span>Por página:</span>
            <select
              v-model.number="filters.per_page"
              class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-medium text-slate-700 focus:border-emerald-500 focus:outline-none"
              @change="loadTransactions(1)"
            >
              <option :value="5">5</option>
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
            </select>
          </label>
        </div>

        <div class="flex gap-2">
          <button
            type="button"
            :disabled="walletStore.pagination.current_page <= 1 || walletStore.loading"
            class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
            @click="loadTransactions(walletStore.pagination.current_page - 1)"
          >
            Anterior
          </button>
          <button
            type="button"
            :disabled="
              walletStore.pagination.current_page >= walletStore.pagination.last_page ||
              walletStore.loading
            "
            class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
            @click="loadTransactions(walletStore.pagination.current_page + 1)"
          >
            Próxima
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
