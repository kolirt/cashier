import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Page } from './types'

// Custom page creation. `key` is a slug ([a-z0-9-_], ≤64), unique per shop (422 on `key`).
type CreatePagePayload = {
  shop_id: string
  key: string
  title: Record<string, string>
}

type CreatePageOptions = {
  form?: ValidationFormSink
}

type CreatePageResponse = {
  ok: true
  result: Page
}

async function createPage(payload: CreatePagePayload, options: CreatePageOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreatePageResponse>('/api/crm/pages', payload, { form: options.form, asJson: true })
}

export { createPage, type CreatePageOptions, type CreatePagePayload, type CreatePageResponse }
