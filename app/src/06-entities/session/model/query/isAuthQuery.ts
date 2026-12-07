import type { Query } from '@tanstack/vue-query'

// Predicate for evicting auth-dependent queries on logout / 401.
function isAuthQuery(query: Query): boolean {
  return query.meta?.requiresAuth === true
}

export { isAuthQuery }
