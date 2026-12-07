import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { ClientCard } from './types'

type GetClientCardParams = {
  shop_id: string
  phone: string
}

type GetClientCardResponse = {
  ok: true
  result: ClientCard
}

async function getClientCard(params: GetClientCardParams) {
  const { get } = useHttpRequest()
  return get<GetClientCardResponse>('/api/crm/call-center/client-card', params)
}

export { getClientCard, type GetClientCardParams, type GetClientCardResponse }
