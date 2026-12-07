import type { BalanceType } from '@/06-entities/balance-type'

export interface BalanceTypeFormProps {
  // Existing balance type → edit mode; absent → create mode.
  balanceType?: BalanceType | null
}
