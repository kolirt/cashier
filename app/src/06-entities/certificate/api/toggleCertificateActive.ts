import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Certificate } from './types'

type ToggleCertificateActiveResponse = {
  ok: true
  result: Certificate
}

// A redeemed certificate cannot be toggled — the backend answers 400.
async function toggleCertificateActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleCertificateActiveResponse>(`/api/crm/certificates/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleCertificateActive, type ToggleCertificateActiveResponse }
