import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { DeliveryMethod } from './types'

type GetDeliveryMethodResponse = {
  ok: true
  result: DeliveryMethod
}

async function getDeliveryMethod(id: string) {
  const { get } = useHttpRequest()
  return get<GetDeliveryMethodResponse>(`/api/crm/delivery-methods/${id}`)
}

export { getDeliveryMethod, type GetDeliveryMethodResponse }
