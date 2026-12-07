import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { CheckboxConfigPayload, Privat24ConfigPayload } from './createCashRegister'
import type { CashRegister } from './types'

// To KEEP a stored secret — omit its key entirely. To replace it — send the object.
type UpdateCashRegisterPayload = {
  name: string
  is_production: boolean
  enable_cash: boolean
  enable_email_notification: boolean
  enable_sms_notification: boolean
  shop_id?: string | null
  is_active: boolean
  checkbox_config?: CheckboxConfigPayload
  privat24_config?: Privat24ConfigPayload
}

type UpdateCashRegisterOptions = {
  form?: ValidationFormSink
}

type UpdateCashRegisterResponse = {
  ok: true
  result: CashRegister
}

async function updateCashRegister(id: string, payload: UpdateCashRegisterPayload, options: UpdateCashRegisterOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateCashRegisterResponse>(`/api/crm/cash-registers/${id}`, payload, { asJson: true, form: options.form })
}

export { updateCashRegister, type UpdateCashRegisterOptions, type UpdateCashRegisterPayload, type UpdateCashRegisterResponse }
