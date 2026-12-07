import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Region } from './types'

type GetRegionResponse = {
  ok: true
  result: Region
}

async function getRegion(id: string) {
  const { get } = useHttpRequest()
  return get<GetRegionResponse>(`/api/crm/regions/${id}`)
}

export { getRegion, type GetRegionResponse }
