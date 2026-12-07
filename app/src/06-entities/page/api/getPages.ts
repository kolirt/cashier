import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Page, PagesListMeta } from './types'

type GetPagesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
}

type GetPagesResponse = {
  ok: true
  result: {
    items: Page[]
    meta: PagesListMeta
  }
}

async function getPages(params: GetPagesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetPagesResponse>('/api/crm/pages', params)
}

export { getPages, type GetPagesParams, type GetPagesResponse }
