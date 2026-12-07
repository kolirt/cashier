import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Tag } from './types'

type GetTagResponse = {
  ok: true
  result: Tag
}

async function getTag(id: string) {
  const { get } = useHttpRequest()
  return get<GetTagResponse>(`/api/crm/tags/${id}`)
}

export { getTag, type GetTagResponse }
