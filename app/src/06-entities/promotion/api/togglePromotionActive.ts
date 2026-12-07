import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promotion } from './types'

type TogglePromotionActiveResponse = {
  ok: true
  result: Promotion
}

async function togglePromotionActive(id: string) {
  const { post } = useHttpRequest()
  return post<TogglePromotionActiveResponse>(`/api/crm/promotions/${id}/toggle-active`, {}, { asJson: true })
}

export { togglePromotionActive, type TogglePromotionActiveResponse }
