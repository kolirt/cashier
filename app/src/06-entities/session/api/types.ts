// Flat grant row as `me` returns it (scope + scopeId per row).
type SessionGrant = {
  section: string
  action: string
  scope: 'all' | 'shop' | 'region'
  scopeId: string | null
}

// The authenticated admin user. This IS the type the rest of the app uses —
// no separate domain model, no DTO mapping (api/types.ts is the single source of truth).
type User = {
  id: string
  name: string
  email: string
  is_admin: boolean
  is_active: boolean
  grants: SessionGrant[]
  // Softphone login used to subscribe to the operator's call-center Reverb channel;
  // null when the admin hasn't configured one for this user yet.
  softphone_login: string | null
}

export type { SessionGrant, User }
