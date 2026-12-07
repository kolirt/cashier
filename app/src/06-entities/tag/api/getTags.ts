import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Tag, TagsListMeta } from './types'

type GetTagsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetTagsResponse = {
  ok: true
  result: {
    items: Tag[]
    meta: TagsListMeta
  }
}

async function getTags(params: GetTagsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetTagsResponse>('/api/crm/tags', params)
}

export { getTags, type GetTagsParams, type GetTagsResponse }
