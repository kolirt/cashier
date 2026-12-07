type PromocodeType = 'free_delivery' | 'order_discount' | 'product_discount' | 'category_discount'

type Promocode = {
  id: string
  region_id: string
  code: string
  type: PromocodeType
  // Exactly one of percent / amount is set (free_delivery has neither).
  percent: number | null
  // Kopecks (integer).
  amount: number | null
  can_used_with_promotions: boolean
  is_used_once: boolean
  is_personal: boolean
  first_order_only: boolean
  // Kopecks (integer), null = no minimum.
  min_order_amount: number | null
  // Kopecks (integer), null = no ceiling.
  max_discount: number | null
  // Total usage limit, null = unlimited.
  limit: number | null
  // ISO datetime strings, null = open-ended.
  started_at: string | null
  expired_at: string | null
  // Only relevant for product_discount / category_discount respectively.
  product_ids: string[]
  category_ids: string[]
  // Read-only usage counter.
  used: number
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type PromocodesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Promocode, PromocodeType, PromocodesListMeta }
