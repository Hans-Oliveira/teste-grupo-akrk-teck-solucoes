import { defineStore } from 'pinia';
import { ref } from 'vue';
import { walletService } from '../services/walletService';
import { extractApiError } from '../utils/apiError';

export const useWalletStore = defineStore('wallet', () => {
  const balance = ref('0.00');
  const monthlyDeposits = ref('0.00');
  const monthlyWithdrawals = ref('0.00');
  const recentTransactions = ref([]);
  const transactions = ref([]);
  const pagination = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 10,
  });
  const loading = ref(false);
  const error = ref(null);
  const successMessage = ref(null);

  function clearFeedback() {
    error.value = null;
    successMessage.value = null;
  }

  async function fetchDashboard() {
    loading.value = true;
    error.value = null;
    try {
      const data = await walletService.getDashboard();
      balance.value = data.balance;
      monthlyDeposits.value = data.monthly_deposits;
      monthlyWithdrawals.value = data.monthly_withdrawals;
      recentTransactions.value = data.recent_transactions || [];
      return data;
    } catch (err) {
      error.value = extractApiError(err, 'Erro ao carregar o dashboard.');
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deposit(payload) {
    loading.value = true;
    clearFeedback();
    try {
      const data = await walletService.deposit(payload);
      successMessage.value = data.message || 'Depósito realizado com sucesso.';
      await fetchDashboard();
      return data;
    } catch (err) {
      error.value = extractApiError(err, 'Erro ao realizar depósito.');
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function withdraw(payload) {
    loading.value = true;
    clearFeedback();

    const numericAmount = Number(payload.amount);
    const numericBalance = Number(balance.value);

    if (numericAmount > numericBalance) {
      error.value = 'Saldo insuficiente para realizar o saque.';
      loading.value = false;
      throw new Error(error.value);
    }

    try {
      const data = await walletService.withdraw(payload);
      successMessage.value = data.message || 'Saque realizado com sucesso.';
      await fetchDashboard();
      return data;
    } catch (err) {
      error.value = extractApiError(err, 'Erro ao realizar saque.');
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function fetchTransactions(filters = {}) {
    loading.value = true;
    error.value = null;
    try {
      const cleanParams = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== '' && value !== null && value !== undefined)
      );
      const data = await walletService.getTransactions(cleanParams);
      transactions.value = data.data || [];
      pagination.value = {
        current_page: data.current_page || 1,
        last_page: data.last_page || 1,
        total: data.total || 0,
        per_page: data.per_page || 10,
      };
      return data;
    } catch (err) {
      error.value = extractApiError(err, 'Erro ao carregar histórico de transações.');
      throw err;
    } finally {
      loading.value = false;
    }
  }

  return {
    balance,
    monthlyDeposits,
    monthlyWithdrawals,
    recentTransactions,
    transactions,
    pagination,
    loading,
    error,
    successMessage,
    clearFeedback,
    fetchDashboard,
    deposit,
    withdraw,
    fetchTransactions,
  };
});
