// CRM user as the backend returns it (ids are 26-char ULID strings).
type User = {
  id: string
  name: string
  email: string
  is_admin: boolean
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type UsersListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

// Grant as the grants editor endpoints exchange it (scope 'all' carries no ids).
type UserGrantScope = 'all' | 'shops' | 'regions'

type UserGrant = {
  section: string
  action: string
  scope: UserGrantScope
  ids?: string[]
}

export type { User, UserGrant, UserGrantScope, UsersListMeta }
