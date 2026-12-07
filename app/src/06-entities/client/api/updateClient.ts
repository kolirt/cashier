import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Client } from './types'

type UpdateClientPayload = {
  name?: string | null
  phone?: string | null
  email?: string | null
  birth_date?: string | null
  note?: string | null
}

type UpdateClientOptions = {
  form?: ValidationFormSink
}

type UpdateClientResponse = {
  ok: true
  result: Client
}

async function updateClient(id: string, payload: UpdateClientPayload, options: UpdateClientOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateClientResponse>(`/api/crm/clients/${id}`, payload, { asJson: true, form: options.form })
}

export { updateClient, type UpdateClientOptions, type UpdateClientPayload, type UpdateClientResponse }
