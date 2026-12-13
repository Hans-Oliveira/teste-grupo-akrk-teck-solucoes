<template>
  <div
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/30 backdrop-blur-[1px]"
    role="status"
    aria-live="polite"
    aria-label="Carregando"
  >
    <div class="flex flex-col items-center gap-3 rounded-2xl border border-slate-200 bg-white px-8 py-6 shadow-lg">
      <div class="h-9 w-9 animate-spin rounded-full border-4 border-slate-200 border-t-emerald-500"></div>
      <span class="text-sm font-medium text-slate-600">Carregando...</span>
    </div>
  </div>
</template>
