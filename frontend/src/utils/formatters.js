/**
 * Formata um valor numérico para moeda brasileira (ex.: "R$ 2.500,00").
 */
export function formatCurrency(value) {
  const number = Number(value || 0);
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  }).format(number);
}

/**
 * Aplica máscara de moeda com prefixo "R$ " enquanto o usuário digita.
 */
export function formatCurrencyInput(rawValue) {
  const digits = String(rawValue ?? '').replace(/\D/g, '');
  if (!digits) return '';
  const numeric = Number(digits) / 100;
  return formatCurrency(numeric);
}

/**
 * Aplica máscara decimal brasileira (ex.: "1.500,00") sem o prefixo "R$ " para inputs com prefixo fixo.
 */
export function formatDecimalInput(rawValue) {
  const digits = String(rawValue ?? '').replace(/\D/g, '');
  if (!digits) return '';
  const numeric = Number(digits) / 100;
  return new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(numeric);
}

/**
 * Converte o valor mascarado do input (ex.: "1.500,00") para número decimal (ex.: 1500).
 */
export function parseCurrencyInput(formattedValue) {
  const digits = String(formattedValue ?? '').replace(/\D/g, '');
  if (!digits) return 0;
  return Number((Number(digits) / 100).toFixed(2));
}

/**
 * Formata uma data/hora ISO da API para o padrão brasileiro (ex.: "13/12/2026, 18:30").
 */
export function formatDateTime(value) {
  if (!value) return '-';
  return new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(new Date(value));
}
