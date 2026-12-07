type Ingredient = {
  id: string
  region_id: string
  name: Record<string, string>
  frontpad_id: number | null
  external_codes: Record<string, string> | null
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type IngredientsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Ingredient, IngredientsListMeta }
