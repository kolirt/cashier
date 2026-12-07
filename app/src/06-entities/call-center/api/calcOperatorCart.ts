import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CallCenterCartItem, CartCalcResult, ManualDiscountInput } from './types'

type CalcOperatorCartPayload = {
  shop_id: string
  region_id?: string
  items: CallCenterCartItem[]
  manual?: ManualDiscountInput
  promocode?: string
}

type CalcOperatorCartResponse = {
  ok: true
  result: CartCalcResult
}

// Side-effect-free preview — POST only because the item list doesn't fit a GET query string.
async function calcOperatorCart(payload: CalcOperatorCartPayload) {
  const { post } = useHttpRequest()
  return post<CalcOperatorCartResponse>('/api/crm/call-center/cart/calc', payload, { asJson: true })
}

export { calcOperatorCart, type CalcOperatorCartPayload, type CalcOperatorCartResponse }
