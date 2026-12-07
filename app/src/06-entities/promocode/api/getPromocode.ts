import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promocode } from './types'

type GetPromocodeResponse = {
  ok: true
  result: Promocode
}

async function getPromocode(id: string) {
  const { get } = useHttpRequest()
  return get<GetPromocodeResponse>(`/api/crm/promocodes/${id}`)
}

export { getPromocode, type GetPromocodeResponse }
