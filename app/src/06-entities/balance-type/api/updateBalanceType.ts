import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { BalanceType } from './types'

// region_id is fixed at creation — only these fields are editable.
type UpdateBalanceTypePayload = {
  name?: Record<string, string>
  code?: string
  order_reward_percent?: number
  withdraw_rate?: number
}

type UpdateBalanceTypeOptions = {
  form?: ValidationFormSink
}

type UpdateBalanceTypeResponse = {
  ok: true
  result: BalanceType
}

async function updateBalanceType(id: string, payload: UpdateBalanceTypePayload, options: UpdateBalanceTypeOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateBalanceTypeResponse>(`/api/crm/balance-types/${id}`, payload, { asJson: true, form: options.form })
}

export {
  updateBalanceType,
  type UpdateBalanceTypeOptions,
  type UpdateBalanceTypePayload,
  type UpdateBalanceTypeResponse
}
