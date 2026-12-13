import axios from 'axios';
import router from '../router';
import { useAuthStore } from '../stores/auth';
import { useUiStore } from '../stores/ui';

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

api.interceptors.request.use(
  (config) => {
    const authStore = useAuthStore();
    const uiStore = useUiStore();

    if (!config._retriedWithFallback) {
      uiStore.startLoading();
    }

    config.baseURL = authStore.apiUrl;

    if (authStore.token) {
      config.headers.Authorization = `Bearer ${authStore.token}`;
    }
    return config;
  },
  (error) => {
    useUiStore().stopLoading();
    return Promise.reject(error);
  }
);

api.interceptors.response.use(
  (response) => {
    useUiStore().stopLoading();
    return response;
  },
  async (error) => {
    const config = error.config;

    // Se falhar por erro de rede (servidor local offline), muda para a VM e tenta novamente
    if (!error.response && config && !config._retriedWithFallback) {
      const authStore = useAuthStore();
      if (authStore.apiUrl !== FALLBACK_URL) {
        config._retriedWithFallback = true;
        authStore.switchToFallbackApi(FALLBACK_URL);
        config.baseURL = FALLBACK_URL;
        return api(config);
      }
    }

    useUiStore().stopLoading();

    if (error.response?.status === 401) {
      const authStore = useAuthStore();
      authStore.clearSession();

      if (router.currentRoute.value.name !== 'login') {
        authStore.error = 'Sua sessão foi encerrada porque outro login foi realizado ou o token expirou.';
        router.push({ name: 'login' });
      }
    }

    return Promise.reject(error);
  }
);

export default api;
