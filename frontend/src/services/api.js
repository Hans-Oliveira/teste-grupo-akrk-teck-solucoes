import axios from 'axios';
import { useAuthStore } from '../stores/auth';

const PRIMARY_URL = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api';
const FALLBACK_URL = import.meta.env.VITE_FALLBACK_API_URL || 'https://34.58.122.248.sslip.io/api';

const api = axios.create({
  baseURL: PRIMARY_URL,
  timeout: 8000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const authStore = useAuthStore();
  config.baseURL = authStore.apiUrl;

  if (authStore.token) {
    config.headers.Authorization = `Bearer ${authStore.token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const config = error.config;

    // Tenta conectar localmente, caso falhe muda para o fallback (VM)
    if (!error.response && config && !config._retriedWithFallback) {
      const authStore = useAuthStore();
      if (authStore.apiUrl !== FALLBACK_URL) {
        config._retriedWithFallback = true;
        authStore.switchToFallbackApi(FALLBACK_URL);
        config.baseURL = FALLBACK_URL;
        return api(config);
      }
    }

    if (error.response?.status === 401) {
      const authStore = useAuthStore();
      authStore.clearSession();
    }

    return Promise.reject(error);
  }
);

export default api;
