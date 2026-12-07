import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { CashRegister } from './types'

// Write-only secrets — never returned by the backend (see checkbox_configured / has_privat24).
type CheckboxConfigPayload = {
  login: string
  password: string
  license_key: string
}

type Privat24ConfigPayload = {
  token: string
  proxy?: string
}

type CreateCashRegisterPayload = {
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

type CreateCashRegisterOptions = {
  form?: ValidationFormSink
}

type CreateCashRegisterResponse = {
  ok: true
  result: CashRegister
}

async function createCashRegister(payload: CreateCashRegisterPayload, options: CreateCashRegisterOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateCashRegisterResponse>('/api/crm/cash-registers', payload, { asJson: true, form: options.form })
}

export {
  createCashRegister,
  type CheckboxConfigPayload,
  type CreateCashRegisterOptions,
  type CreateCashRegisterPayload,
  type CreateCashRegisterResponse,
  type Privat24ConfigPayload
}
