import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

export const useUiStore = defineStore('ui', () => {
  const activeRequests = ref(0);

  const isLoading = computed(() => activeRequests.value > 0);

  function startLoading() {
    activeRequests.value += 1;
  }

  function stopLoading() {
    activeRequests.value = Math.max(0, activeRequests.value - 1);
  }

  return {
    activeRequests,
    isLoading,
    startLoading,
    stopLoading,
  };
});
