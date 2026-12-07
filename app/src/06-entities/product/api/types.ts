type Product = {
  id: string
  region_id: string
  category_id: string | null
  name: Record<string, string>
  description: Record<string, string> | null
  // Absolute URL of the product photo (File mechanism), null when not set.
  image: string | null
  tag_ids: string[]
  ingredient_ids: string[]
  option_ids: string[]
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type ProductsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Product, ProductsListMeta }
