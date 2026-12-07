// Region name is multilingual: locale → value (locales come from the owning shop).
type Region = {
  id: string
  shop_id: string
  name: Record<string, string>
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type RegionsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Region, RegionsListMeta }
