import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Certificate } from './types'

type CreateCertificatePayload = {
  region_id: string
  // Leave empty to have the backend generate a code.
  code?: string | null
  client_id?: string | null
  // Face value in kopecks (integer).
  nominal: number
  expires_at?: string | null
}

type CreateCertificateOptions = {
  form?: ValidationFormSink
}

type CreateCertificateResponse = {
  ok: true
  result: Certificate
}

async function createCertificate(payload: CreateCertificatePayload, options: CreateCertificateOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateCertificateResponse>('/api/crm/certificates', payload, { asJson: true, form: options.form })
}

export { createCertificate, type CreateCertificateOptions, type CreateCertificatePayload, type CreateCertificateResponse }
