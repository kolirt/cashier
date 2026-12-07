import { useInfiniteQuery as useInfiniteQueryMaster } from '@tanstack/vue-query'

// SSR-enabled infinite variant. Owned typed const binding, not a bare re-export.
export const useSsrInfiniteQuery: typeof useInfiniteQueryMaster = useInfiniteQueryMaster
