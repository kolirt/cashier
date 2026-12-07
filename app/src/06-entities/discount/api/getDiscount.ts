import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Discount } from './types'

type GetDiscountResponse = {
  ok: true
  result: Discount
}

async function getDiscount(id: string) {
  const { get } = useHttpRequest()
  return get<GetDiscountResponse>(`/api/crm/discounts/${id}`)
}

export { getDiscount, type GetDiscountResponse }
