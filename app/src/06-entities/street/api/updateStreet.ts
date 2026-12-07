import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Street } from './types'

type UpdateStreetPayload = {
  name: Record<string, string>
}

type UpdateStreetOptions = {
  form?: ValidationFormSink
}

type UpdateStreetResponse = {
  ok: true
  result: Street
}

async function updateStreet(id: string, payload: UpdateStreetPayload, options: UpdateStreetOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateStreetResponse>(`/api/crm/streets/${id}`, payload, { asJson: true, form: options.form })
}

export { updateStreet, type UpdateStreetOptions, type UpdateStreetPayload, type UpdateStreetResponse }
