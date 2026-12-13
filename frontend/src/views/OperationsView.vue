<script setup>
import { computed, onMounted, ref } from 'vue';
import { useWalletStore } from '../stores/wallet';
import { formatCurrency, formatDecimalInput, parseCurrencyInput } from '../utils/formatters';

const walletStore = useWalletStore();

const depositAmount = ref('');
const depositDescription = ref('');
const depositSuccess = ref('');
const depositError = ref('');

const withdrawAmount = ref('');
const withdrawDescription = ref('');
const withdrawSuccess = ref('');
const withdrawError = ref('');

const quickDepositOptions = [50, 100, 500];

onMounted(() => {
  walletStore.fetchDashboard();
});

const numericBalance = computed(() => Number(walletStore.balance || 0));

const numericWithdrawAmount = computed(() => parseCurrencyInput(withdrawAmount.value));

const hasInsufficientBalance = computed(() => {
  return numericWithdrawAmount.value > numericBalance.value;
});

function onDepositInput(event) {
  depositError.value = '';
  depositSuccess.value = '';
  depositAmount.value = formatDecimalInput(event.target.value);
}

function addQuickDeposit(value) {
  depositError.value = '';
  depositSuccess.value = '';
  const current = parseCurrencyInput(depositAmount.value);
  const nextCents = Math.round((current + value) * 100);
  depositAmount.value = formatDecimalInput(String(nextCents));
}

function onWithdrawInput(event) {
  withdrawError.value = '';
  withdrawSuccess.value = '';
  withdrawAmount.value = formatDecimalInput(event.target.value);
}

async function handleDeposit() {
  depositSuccess.value = '';
  depositError.value = '';

  const amount = parseCurrencyInput(depositAmount.value);
  if (amount < 0.01) {
    depositError.value = 'Informe um valor válido de no mínimo R$ 0,01.';
    return;
  }

  try {
    const data = await walletStore.deposit({
      amount,
      description: depositDescription.value.trim() || undefined,
    });
    depositSuccess.value =
      data.message || `Depósito de ${formatCurrency(amount)} realizado com sucesso!`;
    depositAmount.value = '';
    depositDescription.value = '';
  } catch {
    depositError.value = walletStore.error || 'Erro ao realizar depósito.';
  }
}

async function handleWithdraw() {
  withdrawSuccess.value = '';
  withdrawError.value = '';

  const amount = parseCurrencyInput(withdrawAmount.value);
  if (amount < 0.01) {
    withdrawError.value = 'Informe um valor válido de no mínimo R$ 0,01.';
    return;
  }

  if (amount > numericBalance.value) {
    withdrawError.value = `Saldo insuficiente para este saque (máx: ${formatCurrency(numericBalance.value)}).`;
    return;
  }

  try {
    const data = await walletStore.withdraw({
      amount,
      description: withdrawDescription.value.trim() || undefined,
    });
    withdrawSuccess.value =
      data.message || `Saque de ${formatCurrency(amount)} realizado com sucesso!`;
    withdrawAmount.value = '';
    withdrawDescription.value = '';
  } catch {
    withdrawError.value = walletStore.error || 'Erro ao realizar saque.';
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white px-6 py-4 shadow-xs">
      <div>
        <h1 class="text-xl font-bold text-slate-900">Depósito e Saque</h1>
        <p class="text-sm text-slate-500">Movimente o saldo da sua carteira digital</p>
      </div>
      <div class="text-right">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Saldo disponível</p>
        <p class="text-2xl font-bold text-slate-900">
          {{ formatCurrency(walletStore.balance) }}
        </p>
      </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
      <!-- Card Depósito -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="h-5 w-5"
            >
              <circle cx="12" cy="12" r="10" />
              <path d="M12 8v8" />
              <path d="m8 12 4 4 4-4" />
            </svg>
          </div>
          <h2 class="text-lg font-bold text-slate-900">Realizar Depósito</h2>
        </div>

        <div
          v-if="depositSuccess"
          class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
        >
          {{ depositSuccess }}
        </div>

        <div
          v-if="depositError"
          class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
        >
          {{ depositError }}
        </div>

        <form class="mt-5 space-y-4" novalidate @submit.prevent="handleDeposit">
          <div>
            <label for="deposit-amount" class="mb-1.5 block text-sm font-medium text-slate-700">
              Valor do depósito (R$)
            </label>
            <div class="flex overflow-hidden rounded-lg border border-slate-300 focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20">
              <span class="flex items-center border-r border-slate-300 bg-slate-50 px-3.5 text-sm font-medium text-slate-600">
                R$
              </span>
              <input
                id="deposit-amount"
                :value="depositAmount"
                type="text"
                inputmode="numeric"
                placeholder="0,00"
                class="w-full px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none"
                @input="onDepositInput"
              />
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
              <button
                v-for="quick in quickDepositOptions"
                :key="quick"
                type="button"
                class="cursor-pointer rounded-full border border-slate-300 bg-slate-200 px-3 py-1 text-xs font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-50"
                @click="addQuickDeposit(quick)"
              >
                + R$ {{ quick }}
              </button>
            </div>
          </div>

          <div>
            <label for="deposit-desc" class="mb-1.5 block text-sm font-medium text-slate-700">
              Descrição <span class="font-normal text-slate-400">(opcional)</span>
            </label>
            <input
              id="deposit-desc"
              v-model="depositDescription"
              type="text"
              maxlength="255"
              placeholder="Ex.: Depósito via PIX"
              class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
            />
          </div>

          <button
            type="submit"
            :disabled="walletStore.loading"
            class="w-full cursor-pointer rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{ walletStore.loading ? 'Processando...' : 'Confirmar Depósito' }}
          </button>

          <p class="text-center text-xs font-medium text-emerald-500">
            * Depósitos são creditados instantaneamente
          </p>
        </form>
      </div>

      <!-- Card Saque -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-200 text-slate-700">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="h-5 w-5"
            >
              <circle cx="12" cy="12" r="10" />
              <path d="M12 16V8" />
              <path d="m8 12 4-4 4 4" />
            </svg>
          </div>
          <h2 class="text-lg font-bold text-slate-900">Realizar Saque</h2>
        </div>

        <div
          v-if="withdrawSuccess"
          class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
        >
          {{ withdrawSuccess }}
        </div>

        <div
          v-if="withdrawError"
          class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
        >
          {{ withdrawError }}
        </div>

        <form class="mt-5 space-y-4" novalidate @submit.prevent="handleWithdraw">
          <div>
            <label for="withdraw-amount" class="mb-1.5 block text-sm font-medium text-slate-700">
              Valor do saque (R$)
            </label>
            <div
              :class="[
                'flex overflow-hidden rounded-lg border focus-within:ring-2',
                hasInsufficientBalance
                  ? 'border-red-400 focus-within:border-red-500 focus-within:ring-red-500/20'
                  : 'border-slate-300 focus-within:border-emerald-500 focus-within:ring-emerald-500/20',
              ]"
            >
              <span class="flex items-center border-r border-slate-300 bg-slate-50 px-3.5 text-sm font-medium text-slate-600">
                R$
              </span>
              <input
                id="withdraw-amount"
                :value="withdrawAmount"
                type="text"
                inputmode="numeric"
                placeholder="0,00"
                class="w-full px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none"
                @input="onWithdrawInput"
              />
            </div>

            <p
              v-if="hasInsufficientBalance"
              class="mt-2 text-xs font-medium text-red-600"
            >
              Saldo insuficiente. Máximo disponível: {{ formatCurrency(numericBalance) }}
            </p>
            <p v-else class="mt-2 text-xs text-slate-500">
              Máximo disponível: {{ formatCurrency(numericBalance) }}
            </p>
          </div>

          <div>
            <label for="withdraw-desc" class="mb-1.5 block text-sm font-medium text-slate-700">
              Descrição <span class="font-normal text-slate-400">(opcional)</span>
            </label>
            <input
              id="withdraw-desc"
              v-model="withdrawDescription"
              type="text"
              maxlength="255"
              placeholder="Ex.: Saque em conta"
              class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
            />
          </div>

          <button
            type="submit"
            :disabled="walletStore.loading || hasInsufficientBalance"
            class="w-full cursor-pointer rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {{ walletStore.loading ? 'Processando...' : 'Confirmar Saque' }}
          </button>
        </form>
      </div>
    </div>
  </div>
</template>
