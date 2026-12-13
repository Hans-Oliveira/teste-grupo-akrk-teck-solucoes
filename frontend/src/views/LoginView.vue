<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import walletLogo from '../assets/wallet-logo.svg';
import { useAuthStore } from '../stores/auth';

const authStore = useAuthStore();
const router = useRouter();

const mode = ref('login');
const name = ref('');
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');

const fieldErrors = reactive({
  name: '',
  email: '',
  password: '',
  passwordConfirmation: '',
});

function clearFieldErrors() {
  fieldErrors.name = '';
  fieldErrors.email = '';
  fieldErrors.password = '';
  fieldErrors.passwordConfirmation = '';
}

function switchMode(newMode) {
  mode.value = newMode;
  clearFieldErrors();
  authStore.error = null;
}

function validateForm() {
  clearFieldErrors();
  let isValid = true;

  if (mode.value === 'register' && name.value.trim().length < 2) {
    fieldErrors.name = 'Informe seu nome completo (mínimo 2 caracteres).';
    isValid = false;
  }

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!email.value.trim()) {
    fieldErrors.email = 'O e-mail é obrigatório.';
    isValid = false;
  } else if (!emailRegex.test(email.value.trim())) {
    fieldErrors.email = 'Informe um e-mail válido.';
    isValid = false;
  }

  if (!password.value) {
    fieldErrors.password = 'A senha é obrigatória.';
    isValid = false;
  } else if (mode.value === 'register' && password.value.length < 8) {
    fieldErrors.password = 'A senha deve ter no mínimo 8 caracteres.';
    isValid = false;
  }

  if (mode.value === 'register') {
    if (!passwordConfirmation.value) {
      fieldErrors.passwordConfirmation = 'Confirme sua senha.';
      isValid = false;
    } else if (password.value !== passwordConfirmation.value) {
      fieldErrors.passwordConfirmation = 'A confirmação de senha não confere.';
      isValid = false;
    }
  }

  return isValid;
}

async function handleSubmit() {
  authStore.error = null;

  if (!validateForm()) {
    return;
  }

  try {
    if (mode.value === 'login') {
      await authStore.login({
        email: email.value.trim(),
        password: password.value,
      });
    } else {
      await authStore.register({
        name: name.value.trim(),
        email: email.value.trim(),
        password: password.value,
        password_confirmation: passwordConfirmation.value,
      });
    }

    router.push({ name: 'dashboard' });
  } catch {
    // Erro já tratado e armazenado em authStore.error
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
      <div class="mb-6 text-center">
        <img :src="walletLogo" alt="Carteira Digital" class="mx-auto mb-3 h-14 w-14" />
        <h1 class="text-2xl font-bold text-slate-900">Carteira Digital</h1>
        <p class="mt-1 text-sm text-slate-500">
          {{
            mode === 'login'
              ? 'Acesse sua conta para gerenciar seu saldo'
              : 'Crie sua conta e comece com  saldo inicial R$ 0,00'
          }}
        </p>
      </div>

      <div
        v-if="authStore.error"
        class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
      >
        {{ authStore.error }}
      </div>

      <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
        <div v-if="mode === 'register'">
          <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
            Nome completo
          </label>
          <input
            id="name"
            v-model="name"
            type="text"
            placeholder="Seu nome"
            :class="[
              'w-full rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:ring-2 focus:outline-none',
              fieldErrors.name
                ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20'
                : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500/20',
            ]"
            @input="fieldErrors.name = ''"
          />
          <p v-if="fieldErrors.name" class="mt-1 text-xs font-medium text-red-600">
            {{ fieldErrors.name }}
          </p>
        </div>

        <div>
          <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
            E-mail
          </label>
          <input
            id="email"
            v-model="email"
            type="email"
            placeholder="teste@fintech.com"
            :class="[
              'w-full rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:ring-2 focus:outline-none',
              fieldErrors.email
                ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20'
                : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500/20',
            ]"
            @input="fieldErrors.email = ''"
          />
          <p v-if="fieldErrors.email" class="mt-1 text-xs font-medium text-red-600">
            {{ fieldErrors.email }}
          </p>
        </div>

        <div>
          <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
            Senha
          </label>
          <input
            id="password"
            v-model="password"
            type="password"
            placeholder="••••••••"
            :class="[
              'w-full rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:ring-2 focus:outline-none',
              fieldErrors.password
                ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20'
                : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500/20',
            ]"
            @input="fieldErrors.password = ''"
          />
          <p v-if="fieldErrors.password" class="mt-1 text-xs font-medium text-red-600">
            {{ fieldErrors.password }}
          </p>
        </div>

        <div v-if="mode === 'register'">
          <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">
            Confirmar senha
          </label>
          <input
            id="password_confirmation"
            v-model="passwordConfirmation"
            type="password"
            placeholder="••••••••"
            :class="[
              'w-full rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:ring-2 focus:outline-none',
              fieldErrors.passwordConfirmation
                ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20'
                : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500/20',
            ]"
            @input="fieldErrors.passwordConfirmation = ''"
          />
          <p v-if="fieldErrors.passwordConfirmation" class="mt-1 text-xs font-medium text-red-600">
            {{ fieldErrors.passwordConfirmation }}
          </p>
        </div>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="w-full cursor-pointer rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:opacity-60"
        >
          {{
            authStore.loading
              ? 'Aguarde...'
              : mode === 'login'
                ? 'Entrar'
                : 'Criar Conta'
          }}
        </button>
      </form>

      <p class="mt-6 text-center text-sm text-slate-500">
        <template v-if="mode === 'login'">
          Não tem uma conta?
          <button
            type="button"
            class="cursor-pointer font-semibold text-emerald-600 hover:text-emerald-700"
            @click="switchMode('register')"
          >
            Criar Conta
          </button>
        </template>
        <template v-else>
          Já tem uma conta?
          <button
            type="button"
            class="cursor-pointer font-semibold text-emerald-600 hover:text-emerald-700"
            @click="switchMode('login')"
          >
            Entrar
          </button>
        </template>
      </p>
    </div>
  </div>
</template>
