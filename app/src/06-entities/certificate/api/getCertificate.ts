import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Certificate } from './types'

type GetCertificateResponse = {
  ok: true
  result: Certificate
}

async function getCertificate(id: string) {
  const { get } = useHttpRequest()
  return get<GetCertificateResponse>(`/api/crm/certificates/${id}`)
}

export { getCertificate, type GetCertificateResponse }
