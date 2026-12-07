type DeliveryMethodType = 'courier' | 'pickup'

type DeliveryMethod = {
  id: string
  region_id: string
  name: Record<string, string>
  type: DeliveryMethodType
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type DeliveryMethodsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { DeliveryMethod, DeliveryMethodType, DeliveryMethodsListMeta }
