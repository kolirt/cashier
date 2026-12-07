import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { ProductVariation } from './types'

type ToggleProductVariationActiveResponse = {
  ok: true
  result: ProductVariation
}

async function toggleProductVariationActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleProductVariationActiveResponse>(`/api/crm/product-variations/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleProductVariationActive, type ToggleProductVariationActiveResponse }
