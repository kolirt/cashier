import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Category } from './types'

type GetCategoryResponse = {
  ok: true
  result: Category
}

async function getCategory(id: string) {
  const { get } = useHttpRequest()
  return get<GetCategoryResponse>(`/api/crm/categories/${id}`)
}

export { getCategory, type GetCategoryResponse }
