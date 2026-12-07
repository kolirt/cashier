// Money is stored on the backend as an integer count of kopecks. Forms edit hryvnias;
// the api layer converts at the boundary. All helpers are pure.

// Hryvnias (form value, possibly a string from an <input>) → integer kopecks.
function toCents(hryvnias: number | string | null | undefined): number {
  const value = typeof hryvnias === 'string' ? Number(hryvnias.replace(',', '.')) : hryvnias
  if (value === null || value === undefined || !Number.isFinite(value)) return 0
  return Math.round(value * 100)
}

// Integer kopecks → hryvnias as a number (2-decimal precision).
function fromCents(cents: number | null | undefined): number {
  if (cents === null || cents === undefined || !Number.isFinite(cents)) return 0
  return Math.round(cents) / 100
}

// Integer kopecks → localized display string, e.g. "1 234,50 ₴".
function formatMoney(cents: number | null | undefined): string {
  const formatter = new Intl.NumberFormat('uk-UA', {
    style: 'currency',
    currency: 'UAH',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })
  return formatter.format(fromCents(cents))
}

export { formatMoney, fromCents, toCents }
