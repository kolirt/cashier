import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Certificate, CertificatesListMeta } from './types'

type GetCertificatesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetCertificatesResponse = {
  ok: true
  result: {
    items: Certificate[]
    meta: CertificatesListMeta
  }
}

async function getCertificates(params: GetCertificatesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetCertificatesResponse>('/api/crm/certificates', params)
}

export { getCertificates, type GetCertificatesParams, type GetCertificatesResponse }
