import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Client } from './types'

type CreateClientPayload = {
  shop_id: string
  name?: string | null
  phone?: string | null
  email?: string | null
  birth_date?: string | null
  note?: string | null
  is_active?: boolean
}

type CreateClientOptions = {
  form?: ValidationFormSink
}

type CreateClientResponse = {
  ok: true
  result: Client
}

async function createClient(payload: CreateClientPayload, options: CreateClientOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateClientResponse>('/api/crm/clients', payload, { asJson: true, form: options.form })
}

export { createClient, type CreateClientOptions, type CreateClientPayload, type CreateClientResponse }
