import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { City } from './types'

type UpdateCityPayload = {
  name: Record<string, string>
  sort_order?: number
}

type UpdateCityOptions = {
  form?: ValidationFormSink
}

type UpdateCityResponse = {
  ok: true
  result: City
}

async function updateCity(id: string, payload: UpdateCityPayload, options: UpdateCityOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateCityResponse>(`/api/crm/cities/${id}`, payload, { asJson: true, form: options.form })
}

export { updateCity, type UpdateCityOptions, type UpdateCityPayload, type UpdateCityResponse }
