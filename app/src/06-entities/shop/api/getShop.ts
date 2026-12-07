import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Shop } from './types'

type GetShopResponse = {
  ok: true
  result: Shop
}

async function getShop(id: string) {
  const { get } = useHttpRequest()
  return get<GetShopResponse>(`/api/crm/shops/${id}`)
}

export { getShop, type GetShopResponse }
