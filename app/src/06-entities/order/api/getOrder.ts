import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Order } from './types'

type GetOrderResponse = {
  ok: true
  result: Order
}

async function getOrder(id: string) {
  const { get } = useHttpRequest()
  return get<GetOrderResponse>(`/api/crm/orders/${id}`)
}

export { getOrder, type GetOrderResponse }
