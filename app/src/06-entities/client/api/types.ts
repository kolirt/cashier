type TransactionType = 'order_reward' | 'manual_credit' | 'manual_debit' | 'checkout_withdraw' | 'adjustment'

type Client = {
  id: string
  shop_id: string
  name: string | null
  phone: string | null
  email: string | null
  // ISO date (Y-m-d), null if unset.
  birth_date: string | null
  note: string | null
  is_active: boolean
  phone_verified: boolean
  email_verified: boolean
  google_linked: boolean
  createdAt: string
  updatedAt: string
}

type ClientBalance = {
  balance_type_id: string
  code: string
  name: Record<string, string>
  // Kopecks (integer).
  balance: number
}

type ClientTransaction = {
  id: string
  type: TransactionType
  // Signed kopecks (integer).
  amount: number
  balance_after: number
  order_id: string | null
  source: string | null
  note: string | null
  createdAt: string
}

type ClientDetail = Client & {
  addresses: unknown[]
  receivers: unknown[]
  balances: ClientBalance[]
  // Last 20 transactions embedded alongside the client record.
  transactions: ClientTransaction[]
}

type ClientsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Client, ClientBalance, ClientDetail, ClientsListMeta, ClientTransaction, TransactionType }
