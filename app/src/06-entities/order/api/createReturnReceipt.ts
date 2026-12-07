import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { OrderReceipt } from './types'

type CreateReturnReceiptResponse = {
  ok: true
  result: OrderReceipt
}

// 422 if the order has no signed sell-receipt yet — surfaced via the toast handler.
async function createReturnReceipt(orderId: string) {
  const { post } = useHttpRequest()
  return post<CreateReturnReceiptResponse>(`/api/crm/orders/${orderId}/return-receipt`, {}, { asJson: true })
}

export { createReturnReceipt, type CreateReturnReceiptResponse }
