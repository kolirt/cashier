type CertificateStatus = 'active' | 'redeemed' | 'disabled'

type Certificate = {
  id: string
  region_id: string
  code: string
  // Personal certificate owner (Clients arrive in stage 9); null = bearer.
  client_id: string | null
  // Face value in kopecks (integer).
  nominal: number
  // Remaining balance in kopecks (integer).
  balance: number
  // ISO datetime string, null = never expires.
  expires_at: string | null
  status: CertificateStatus
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type CertificatesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Certificate, CertificateStatus, CertificatesListMeta }
