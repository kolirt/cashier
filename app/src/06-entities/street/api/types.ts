type Street = {
  id: string
  city_id: string
  name: Record<string, string>
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type StreetsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Street, StreetsListMeta }
