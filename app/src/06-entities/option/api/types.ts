type CatalogOption = {
  id: string
  region_id: string
  name: Record<string, string>
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type OptionsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { CatalogOption, OptionsListMeta }
