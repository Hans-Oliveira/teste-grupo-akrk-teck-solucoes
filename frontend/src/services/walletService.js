import api from './api';

export const walletService = {
  async getDashboard() {
    const { data } = await api.get('/wallet/dashboard');
    return data;
  },

  async deposit(payload) {
    const { data } = await api.post('/wallet/deposit', payload);
    return data;
  },

  async withdraw(payload) {
    const { data } = await api.post('/wallet/withdraw', payload);
    return data;
  },

  async getTransactions(params = {}) {
    const { data } = await api.get('/wallet/transactions', { params });
    return data;
  },
};
