import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Discount } from './types'

type ToggleDiscountActiveResponse = {
  ok: true
  result: Discount
}

async function toggleDiscountActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleDiscountActiveResponse>(`/api/crm/discounts/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleDiscountActive, type ToggleDiscountActiveResponse }
