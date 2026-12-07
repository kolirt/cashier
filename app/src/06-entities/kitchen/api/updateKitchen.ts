import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Kitchen } from './types'

type UpdateKitchenPayload = {
  name: string
  frontpad_affiliate?: number | null
  frontpad_point?: number | null
  glovo_store_id?: string | null
  address?: string | null
  lat?: number | null
  lon?: number | null
}

type UpdateKitchenOptions = {
  form?: ValidationFormSink
}

type UpdateKitchenResponse = {
  ok: true
  result: Kitchen
}

async function updateKitchen(id: string, payload: UpdateKitchenPayload, options: UpdateKitchenOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateKitchenResponse>(`/api/crm/kitchens/${id}`, payload, { asJson: true, form: options.form })
}

export { updateKitchen, type UpdateKitchenOptions, type UpdateKitchenPayload, type UpdateKitchenResponse }
