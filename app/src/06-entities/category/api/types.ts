type Category = {
  id: string
  region_id: string
  name: Record<string, string>
  // Absolute URL of the category photo (File mechanism), null when not set.
  image: string | null
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type CategoriesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { CategoriesListMeta, Category }
