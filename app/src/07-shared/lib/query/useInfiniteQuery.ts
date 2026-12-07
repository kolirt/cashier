import { useInfiniteQuery as useInfiniteQueryMaster } from '@tanstack/vue-query'

import { withSsrBlock } from './withSsrBlock'

// Default wrapper — SSR-blocked. See useQuery for the rationale; same opt-out applies.
export const useInfiniteQuery = withSsrBlock(useInfiniteQueryMaster)
