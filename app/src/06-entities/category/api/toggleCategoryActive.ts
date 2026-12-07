import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Category } from './types'

type ToggleCategoryActiveResponse = {
  ok: true
  result: Category
}

async function toggleCategoryActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleCategoryActiveResponse>(`/api/crm/categories/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleCategoryActive, type ToggleCategoryActiveResponse }
