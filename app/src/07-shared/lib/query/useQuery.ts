import { useQuery as useQueryMaster } from '@tanstack/vue-query'

import { withSsrBlock } from './withSsrBlock'

// Default wrapper — SSR-blocked. Use for any query whose data is not needed in
// server-rendered HTML. Import from here, never from `@tanstack/vue-query` directly.
export const useQuery = withSsrBlock(useQueryMaster)
