import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Tag } from './types'

type ToggleTagActiveResponse = {
  ok: true
  result: Tag
}

async function toggleTagActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleTagActiveResponse>(`/api/crm/tags/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleTagActive, type ToggleTagActiveResponse }
