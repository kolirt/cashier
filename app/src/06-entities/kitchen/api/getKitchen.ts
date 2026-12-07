import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Kitchen } from './types'

type GetKitchenResponse = {
  ok: true
  result: Kitchen
}

async function getKitchen(id: string) {
  const { get } = useHttpRequest()
  return get<GetKitchenResponse>(`/api/crm/kitchens/${id}`)
}

export { getKitchen, type GetKitchenResponse }
