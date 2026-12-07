type City = {
  id: string
  region_id: string
  name: Record<string, string>
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type CitiesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { City, CitiesListMeta }
