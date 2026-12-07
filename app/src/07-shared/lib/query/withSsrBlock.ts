import { isRef } from 'vue'

// Forces `enabled: false` during SSR so client-default queries never fetch on the server.
// In a pure SPA `import.meta.env.SSR` is always false, so this is a no-op — kept for parity
// with the convention and to stay SSR-ready.
export function withSsrBlock<T extends (...args: any[]) => any>(master: T): T {
  return ((options: any, ...rest: any[]) => {
    if (import.meta.env.SSR && options && typeof options === 'object' && !isRef(options)) {
      return master({ ...options, enabled: false }, ...rest)
    }
    return master(options, ...rest)
  }) as T
}
