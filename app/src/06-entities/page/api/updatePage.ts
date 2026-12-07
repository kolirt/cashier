import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { PageDetail, PageFieldValue } from './types'

// Per-addition update: a present `object_data`/`array_data` fully replaces the block's
// stored value and is validated by its structure. Files travel as uuids (uploaded first).
type UpdatePageAdditionPayload = {
  id: string
  object_data?: Record<string, PageFieldValue> | null
  array_data?: Array<Record<string, PageFieldValue>> | null
}

type UpdatePagePayload = {
  title?: Record<string, string>
  additions: UpdatePageAdditionPayload[]
}

type UpdatePageOptions = {
  form?: ValidationFormSink
}

type UpdatePageResponse = {
  ok: true
  result: PageDetail
}

// JSON body (no files here): keeps the nested additions/title structure intact so the
// server's dotted validation paths (e.g. `additions.0.object_data.heading`) sink cleanly.
async function updatePage(id: string, payload: UpdatePagePayload, options: UpdatePageOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdatePageResponse>(`/api/crm/pages/${id}`, payload, { form: options.form, asJson: true })
}

export {
  updatePage,
  type UpdatePageAdditionPayload,
  type UpdatePageOptions,
  type UpdatePagePayload,
  type UpdatePageResponse
}
