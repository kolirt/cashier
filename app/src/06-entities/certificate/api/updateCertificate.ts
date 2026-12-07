import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Certificate } from './types'

// Only code and expiry are editable — nominal and balance are immutable.
type UpdateCertificatePayload = {
  code: string
  client_id?: string | null
  expires_at?: string | null
}

type UpdateCertificateOptions = {
  form?: ValidationFormSink
}

type UpdateCertificateResponse = {
  ok: true
  result: Certificate
}

async function updateCertificate(id: string, payload: UpdateCertificatePayload, options: UpdateCertificateOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateCertificateResponse>(`/api/crm/certificates/${id}`, payload, { asJson: true, form: options.form })
}

export { updateCertificate, type UpdateCertificateOptions, type UpdateCertificatePayload, type UpdateCertificateResponse }
