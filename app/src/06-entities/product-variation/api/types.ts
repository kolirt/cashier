type ProductVariation = {
  id: string
  product_id: string
  frontpad_id: number | null
  external_codes: Record<string, string> | null
  // Kopecks (integer).
  price: number
  weight: number | null
  quantity: number | null
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type ProductVariationsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { ProductVariation, ProductVariationsListMeta }
