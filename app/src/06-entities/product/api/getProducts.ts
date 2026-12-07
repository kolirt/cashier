import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Product, ProductsListMeta } from './types'

type GetProductsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  category_id?: string
  is_active?: boolean
}

type GetProductsResponse = {
  ok: true
  result: {
    items: Product[]
    meta: ProductsListMeta
  }
}

async function getProducts(params: GetProductsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetProductsResponse>('/api/crm/products', params)
}

export { getProducts, type GetProductsParams, type GetProductsResponse }
