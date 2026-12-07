import { createQueryKeys } from '@lukemorales/query-key-factory'

// Single source of truth for the session entity's cache namespace.
const sessionKeys = createQueryKeys('session', {
  me: null
})

export { sessionKeys }
