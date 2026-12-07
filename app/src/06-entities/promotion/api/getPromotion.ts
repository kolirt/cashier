import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promotion } from './types'

type GetPromotionResponse = {
  ok: true
  result: Promotion
}

async function getPromotion(id: string) {
  const { get } = useHttpRequest()
  return get<GetPromotionResponse>(`/api/crm/promotions/${id}`)
}

export { getPromotion, type GetPromotionResponse }
