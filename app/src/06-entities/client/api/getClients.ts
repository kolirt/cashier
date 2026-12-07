import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Client, ClientsListMeta } from './types'

type GetClientsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  is_active?: boolean
}

type GetClientsResponse = {
  ok: true
  result: {
    items: Client[]
    meta: ClientsListMeta
  }
}

async function getClients(params: GetClientsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetClientsResponse>('/api/crm/clients', params)
}

export { getClients, type GetClientsParams, type GetClientsResponse }
