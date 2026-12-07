import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Order, OrdersListMeta } from './types'

type GetOrdersParams = {
  page?: number
  perPage?: number
  shop_id?: string
  status?: string
  payment_status?: string
  search?: string
}

type GetOrdersResponse = {
  ok: true
  result: {
    items: Order[]
    meta: OrdersListMeta
  }
}

async function getOrders(params: GetOrdersParams = {}) {
  const { get } = useHttpRequest()
  return get<GetOrdersResponse>('/api/crm/orders', params)
}

export { getOrders, type GetOrdersParams, type GetOrdersResponse }
