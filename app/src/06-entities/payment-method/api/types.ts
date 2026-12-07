type PaymentMethodType = 'cash' | 'card_on_site' | 'wayforpay'

// Read shape: the merchant secret is write-only and never returned by the backend.
type WayforpayConfigRead = {
  merchant_account: string
  is_configured: true
}

// Write shape (create/update): the secret is sent, never read back.
// On update it may be omitted — the backend keeps the stored secret.
type WayforpayConfigWrite = {
  merchant_account: string
  merchant_secret?: string
}

type PaymentMethod = {
  id: string
  region_id: string
  name: Record<string, string>
  type: PaymentMethodType
  wayforpay_config: WayforpayConfigRead | null
  checkbox_payment_type: string
  is_active: boolean
  sort_order: number
  createdAt: string
  updatedAt: string
}

type PaymentMethodsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { PaymentMethod, PaymentMethodType, WayforpayConfigRead, WayforpayConfigWrite, PaymentMethodsListMeta }
