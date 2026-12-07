import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Product } from './types'

type GetProductResponse = {
  ok: true
  result: Product
}

async function getProduct(id: string) {
  const { get } = useHttpRequest()
  return get<GetProductResponse>(`/api/crm/products/${id}`)
}

export { getProduct, type GetProductResponse }
