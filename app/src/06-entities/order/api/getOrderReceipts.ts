import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { OrderReceipt } from './types'

type GetOrderReceiptsResponse = {
  ok: true
  result: {
    items: OrderReceipt[]
  }
}

async function getOrderReceipts(orderId: string) {
  const { get } = useHttpRequest()
  return get<GetOrderReceiptsResponse>(`/api/crm/orders/${orderId}/receipts`)
}

export { getOrderReceipts, type GetOrderReceiptsResponse }
