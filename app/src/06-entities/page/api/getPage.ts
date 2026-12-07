import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { PageDetail } from './types'

type GetPageResponse = {
  ok: true
  result: PageDetail
}

async function getPage(id: string) {
  const { get } = useHttpRequest()
  return get<GetPageResponse>(`/api/crm/pages/${id}`)
}

export { getPage, type GetPageResponse }
