import { useQuery as useQueryMaster } from '@tanstack/vue-query'

// SSR-enabled variant — query fires on the server too. Pair with `await query.suspense()`
// in async setup wrapped by `<Suspense>`. Owned typed const binding, not a bare re-export.
export const useSsrQuery: typeof useQueryMaster = useQueryMaster
