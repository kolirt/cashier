// Matrix row: (shop_id, payment_type, frontpad_status) -> cash_register_id.
// payment_type mirrors order.payment.code; frontpad_status is Frontpad's
// numeric status code, both stored as free-form strings.

type FiscalCondition = {
  id: string
  shop_id: string
  payment_type: string
  frontpad_status: string
  only_if_need_client: boolean
  cash_register_id: string
  createdAt: string
  updatedAt: string
}

type FiscalConditionsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { FiscalCondition, FiscalConditionsListMeta }
