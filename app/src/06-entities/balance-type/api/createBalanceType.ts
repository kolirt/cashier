import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { BalanceType } from './types'

type CreateBalanceTypePayload = {
  region_id: string
  name: Record<string, string>
  code: string
  order_reward_percent: number
  withdraw_rate?: number
  is_active?: boolean
}

type CreateBalanceTypeOptions = {
  form?: ValidationFormSink
}

type CreateBalanceTypeResponse = {
  ok: true
  result: BalanceType
}

async function createBalanceType(payload: CreateBalanceTypePayload, options: CreateBalanceTypeOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateBalanceTypeResponse>('/api/crm/balance-types', payload, { asJson: true, form: options.form })
}

export {
  createBalanceType,
  type CreateBalanceTypeOptions,
  type CreateBalanceTypePayload,
  type CreateBalanceTypeResponse
}
