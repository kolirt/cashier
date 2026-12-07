import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { PaymentMethod, PaymentMethodsListMeta } from './types'

type GetPaymentMethodsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetPaymentMethodsResponse = {
  ok: true
  result: {
    items: PaymentMethod[]
    meta: PaymentMethodsListMeta
  }
}

async function getPaymentMethods(params: GetPaymentMethodsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetPaymentMethodsResponse>('/api/crm/payment-methods', params)
}

export { getPaymentMethods, type GetPaymentMethodsParams, type GetPaymentMethodsResponse }
