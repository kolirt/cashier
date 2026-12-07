import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Ingredient, IngredientsListMeta } from './types'

type GetIngredientsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetIngredientsResponse = {
  ok: true
  result: {
    items: Ingredient[]
    meta: IngredientsListMeta
  }
}

async function getIngredients(params: GetIngredientsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetIngredientsResponse>('/api/crm/ingredients', params)
}

export { getIngredients, type GetIngredientsParams, type GetIngredientsResponse }
