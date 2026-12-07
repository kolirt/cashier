import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Street } from './types'

type CreateStreetPayload = {
  city_id: string
  name: Record<string, string>
  is_active?: boolean
}

type CreateStreetOptions = {
  form?: ValidationFormSink
}

type CreateStreetResponse = {
  ok: true
  result: Street
}

async function createStreet(payload: CreateStreetPayload, options: CreateStreetOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateStreetResponse>('/api/crm/streets', payload, { asJson: true, form: options.form })
}

export { createStreet, type CreateStreetOptions, type CreateStreetPayload, type CreateStreetResponse }
