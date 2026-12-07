import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { ProductVariation, ProductVariationsListMeta } from './types'

type GetProductVariationsParams = {
  page?: number
  perPage?: number
  product_id?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetProductVariationsResponse = {
  ok: true
  result: {
    items: ProductVariation[]
    meta: ProductVariationsListMeta
  }
}

async function getProductVariations(params: GetProductVariationsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetProductVariationsResponse>('/api/crm/product-variations', params)
}

export { getProductVariations, type GetProductVariationsParams, type GetProductVariationsResponse }
