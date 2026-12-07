import { computed, reactive } from 'vue'

import { useLocalPersistence } from '@/07-shared/lib/local-persistence'

import { type User, me } from '../../api'

// Storage keys are declared at the call site (flat dot-namespace) — no central registry.
const SESSION_AUTHENTICATED_KEY = 'session.authenticated'

const { get, set, remove } = useLocalPersistence()

// Module-level singleton state (one instance per app boot).
// SPA (no SSR): safe to read persistence directly at declaration time.
const state = reactive<{ authenticated: boolean; user: User | null }>({
  authenticated: get<boolean>(SESSION_AUTHENTICATED_KEY, false),
  user: null
})

// Setters are bare exported functions — NOT returned from useSessionStore().
function markAuthenticated(): void {
  state.authenticated = true
  set(SESSION_AUTHENTICATED_KEY, true)
}

function clearAuthenticated(): void {
  state.authenticated = false
  state.user = null
  remove(SESSION_AUTHENTICATED_KEY)
}

// Mirror of the `me` payload — kept in the store so `can()` and route middlewares
// work outside component context (the TanStack cache needs an injected queryClient).
function setSessionUser(user: User): void {
  state.user = user
}

// Permission gate: the admin bypasses grants; everyone else needs an exact
// section+action grant (scope does not matter for UI visibility).
function can(section: string, action: string): boolean {
  const user = state.user
  if (!user) return false
  if (user.is_admin) return true
  return user.grants.some((grant) => grant.section === section && grant.action === action)
}

// Ensure the session user is loaded (route middlewares on a hard reload):
// fetch `me` once, dedupe in-flight calls. A 401 is handled by the http-request
// unauthorized handler (it clears the session).
let meInflight: Promise<void> | null = null

async function ensureSessionUser(): Promise<User | null> {
  if (!state.authenticated) return null
  if (state.user) return state.user

  if (!meInflight) {
    meInflight = me()
      .then((response) => {
        setSessionUser(response.result)
      })
      .catch(() => {
        /* 401 handled by the unauthorized handler; transient errors retried by useMeQuery */
      })
      .finally(() => {
        meInflight = null
      })
  }

  await meInflight
  return state.user
}

// Getter composable exposes only computed projections.
function useSessionStore() {
  return {
    isAuthenticated: computed(() => state.authenticated),
    user: computed(() => state.user),
    isAdmin: computed(() => state.user?.is_admin ?? false)
  }
}

export { useSessionStore, markAuthenticated, clearAuthenticated, setSessionUser, can, ensureSessionUser }
