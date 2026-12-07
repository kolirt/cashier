type BalanceType = {
  id: string
  region_id: string
  name: Record<string, string>
  code: string
  // Percent of the order sum credited as bonus (integer 0..100).
  order_reward_percent: number
  // Withdraw rate: how many balance units are consumed per unit spent.
  withdraw_rate: number
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type BalanceTypesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { BalanceType, BalanceTypesListMeta }
