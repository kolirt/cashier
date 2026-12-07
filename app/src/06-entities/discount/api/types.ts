type Discount = {
  id: string
  region_id: string
  product_variation_id: string
  // Promotional price in kopecks (integer).
  price: number
  // ISO datetime strings, null = open-ended.
  start_at: string | null
  end_at: string | null
  // Unit limit, null = unlimited.
  quantity: number | null
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type DiscountsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Discount, DiscountsListMeta }
