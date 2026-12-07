import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { FiscalCondition } from './types'

// shop_id is immutable after create — not part of the update payload.
type UpdateFiscalConditionPayload = {
  payment_type: string
  frontpad_status: string
  only_if_need_client: boolean
  cash_register_id: string
}

type UpdateFiscalConditionOptions = {
  form?: ValidationFormSink
}

type UpdateFiscalConditionResponse = {
  ok: true
  result: FiscalCondition
}

async function updateFiscalCondition(
  id: string,
  payload: UpdateFiscalConditionPayload,
  options: UpdateFiscalConditionOptions = {}
) {
  const { put } = useHttpRequest()
  return put<UpdateFiscalConditionResponse>(`/api/crm/fiscal-conditions/${id}`, payload, { asJson: true, form: options.form })
}

export {
  updateFiscalCondition,
  type UpdateFiscalConditionOptions,
  type UpdateFiscalConditionPayload,
  type UpdateFiscalConditionResponse
}
