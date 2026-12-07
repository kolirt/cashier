import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Kitchen } from './types'

type CreateKitchenPayload = {
  region_id: string
  name: string
  frontpad_affiliate?: number | null
  frontpad_point?: number | null
  glovo_store_id?: string | null
  address?: string | null
  lat?: number | null
  lon?: number | null
  is_active?: boolean
}

type CreateKitchenOptions = {
  form?: ValidationFormSink
}

type CreateKitchenResponse = {
  ok: true
  result: Kitchen
}

async function createKitchen(payload: CreateKitchenPayload, options: CreateKitchenOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateKitchenResponse>('/api/crm/kitchens', payload, { asJson: true, form: options.form })
}

export { createKitchen, type CreateKitchenOptions, type CreateKitchenPayload, type CreateKitchenResponse }
