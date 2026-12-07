import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { FiscalCondition } from './types'

// shop_id is write-once on create — the row is immutable to shop afterwards.
type CreateFiscalConditionPayload = {
  shop_id: string
  payment_type: string
  frontpad_status: string
  only_if_need_client: boolean
  cash_register_id: string
}

type CreateFiscalConditionOptions = {
  form?: ValidationFormSink
}

type CreateFiscalConditionResponse = {
  ok: true
  result: FiscalCondition
}

async function createFiscalCondition(payload: CreateFiscalConditionPayload, options: CreateFiscalConditionOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateFiscalConditionResponse>('/api/crm/fiscal-conditions', payload, { asJson: true, form: options.form })
}

export {
  createFiscalCondition,
  type CreateFiscalConditionOptions,
  type CreateFiscalConditionPayload,
  type CreateFiscalConditionResponse
}
