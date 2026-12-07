import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CategoriesListMeta, Category } from './types'

type GetCategoriesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetCategoriesResponse = {
  ok: true
  result: {
    items: Category[]
    meta: CategoriesListMeta
  }
}

async function getCategories(params: GetCategoriesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetCategoriesResponse>('/api/crm/categories', params)
}

export { getCategories, type GetCategoriesParams, type GetCategoriesResponse }
