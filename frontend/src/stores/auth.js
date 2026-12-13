import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { authService } from '../services/authService';
import { extractApiError } from '../utils/apiError';

const PRIMARY_API_URL = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'));
  const token = ref(localStorage.getItem('auth_token') || null);
  const apiUrl = ref(PRIMARY_API_URL);
  const usingFallback = ref(false);
  const loading = ref(false);
  const error = ref(null);

  const isAuthenticated = computed(() => Boolean(token.value));

  function setSession(userData, tokenValue) {
    user.value = userData;
    token.value = tokenValue;
    localStorage.setItem('auth_user', JSON.stringify(userData));
    localStorage.setItem('auth_token', tokenValue);
  }

  function clearSession() {
    user.value = null;
    token.value = null;
    localStorage.removeItem('auth_user');
    localStorage.removeItem('auth_token');
  }

  function switchToFallbackApi(fallbackUrl) {
    apiUrl.value = fallbackUrl;
    usingFallback.value = true;
  }

  async function register(payload) {
    loading.value = true;
    error.value = null;
    try {
      const data = await authService.register(payload);
      setSession(data.user, data.token);
      return data;
    } catch (err) {
      error.value = extractApiError(err, 'Não foi possível criar a conta.');
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function login(credentials) {
    loading.value = true;
    error.value = null;
    try {
      const data = await authService.login(credentials);
      setSession(data.user, data.token);
      return data;
    } catch (err) {
      error.value = extractApiError(err, 'E-mail ou senha inválidos.');
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function logout() {
    loading.value = true;
    try {
      if (token.value) {
        await authService.logout();
      }
    } catch {
      // Mesmo se o token já tiver expirado, limpa a sessão local
    } finally {
      clearSession();
      loading.value = false;
    }
  }

  async function fetchUser() {
    if (!token.value) return;
    try {
      const data = await authService.me();
      user.value = data.user;
      localStorage.setItem('auth_user', JSON.stringify(data.user));
    } catch {
      clearSession();
    }
  }

  return {
    user,
    token,
    apiUrl,
    usingFallback,
    loading,
    error,
    isAuthenticated,
    setSession,
    clearSession,
    switchToFallbackApi,
    register,
    login,
    logout,
    fetchUser,
  };
});
