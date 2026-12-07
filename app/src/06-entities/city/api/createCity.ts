import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { City } from './types'

type CreateCityPayload = {
  region_id: string
  name: Record<string, string>
  is_active?: boolean
  sort_order?: number
}

type CreateCityOptions = {
  form?: ValidationFormSink
}

type CreateCityResponse = {
  ok: true
  result: City
}

async function createCity(payload: CreateCityPayload, options: CreateCityOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateCityResponse>('/api/crm/cities', payload, { asJson: true, form: options.form })
}

export { createCity, type CreateCityOptions, type CreateCityPayload, type CreateCityResponse }
