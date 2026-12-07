import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Product } from './types'

type ToggleProductActiveResponse = {
  ok: true
  result: Product
}

async function toggleProductActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleProductActiveResponse>(`/api/crm/products/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleProductActive, type ToggleProductActiveResponse }
