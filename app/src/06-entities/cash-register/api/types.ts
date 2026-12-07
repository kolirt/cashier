// Global cash registers (not shop-scoped) that fiscalize sales through Checkbox.
// shop_id is a purely informational tie — no shop-scoping is applied to reads.

type CashRegister = {
  id: string
  name: string
  is_production: boolean
  enable_cash: boolean
  enable_email_notification: boolean
  enable_sms_notification: boolean
  shop_id: string | null
  // Secrets (checkbox_config / privat24_config) are write-only and never returned —
  // only these booleans tell whether they are configured.
  checkbox_configured: boolean
  has_privat24: boolean
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type CashRegistersListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

type Privat24Balance = {
  account: string
  currency: string
  balance: number
  balance_in: number
  balance_out: number
}

type Privat24Transaction = {
  id: string
  account: string
  amount: number
  currency: string
  description: string
  date: string
}

export type {
  CashRegister,
  CashRegistersListMeta,
  Privat24Balance,
  Privat24Transaction
}
