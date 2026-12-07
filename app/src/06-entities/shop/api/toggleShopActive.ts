import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Shop } from './types'

type ToggleShopActiveResponse = {
  ok: true
  result: Shop
}

async function toggleShopActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleShopActiveResponse>(`/api/crm/shops/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleShopActive, type ToggleShopActiveResponse }
