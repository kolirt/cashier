export type BalanceAdjustMode = 'credit' | 'debit'

export interface BalanceAdjustFormProps {
  clientId: string
  balanceTypeId: string
  balanceName: string
  mode: BalanceAdjustMode
}

export type BalanceAdjustModalProps = BalanceAdjustFormProps

export interface BalanceAdjustResult {
  balance: number
}
