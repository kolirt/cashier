import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CatalogOption } from './types'

type GetOptionResponse = {
  ok: true
  result: CatalogOption
}

async function getOption(id: string) {
  const { get } = useHttpRequest()
  return get<GetOptionResponse>(`/api/crm/options/${id}`)
}

export { getOption, type GetOptionResponse }
