function isServer(): boolean {
  return import.meta.env.SSR
}

export function useLocalPersistence() {
  function get<T>(key: string, fallback: T): T
  function get<T>(key: string): T | null
  function get<T>(key: string, fallback?: T): T | null {
    if (isServer()) return fallback ?? null

    try {
      const raw = localStorage.getItem(key)
      if (raw === null) return fallback ?? null
      return JSON.parse(raw) as T
    } catch {
      return fallback ?? null
    }
  }

  function set<T>(key: string, value: T): void {
    if (isServer()) return

    try {
      localStorage.setItem(key, JSON.stringify(value))
    } catch {
      /* quota exceeded / private mode — ignore */
    }
  }

  function remove(key: string): void {
    if (isServer()) return

    localStorage.removeItem(key)
  }

  return { get, set, remove }
}
