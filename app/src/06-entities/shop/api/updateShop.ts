import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { ShopSmtpConfigPayload } from './createShop'
import type { Shop, ShopAuthMethod, ShopType } from './types'

// Backend's UpdateShopRequest requires `type` on update too (verified in the request rules).
type UpdateShopPayload = {
  name: string
  type: ShopType
  domain?: string
  languages?: string[]
  auth_methods?: ShopAuthMethod[]
  smtp_config?: ShopSmtpConfigPayload | null
}

type UpdateShopOptions = {
  form?: ValidationFormSink
}

type UpdateShopResponse = {
  ok: true
  result: Shop
}

async function updateShop(id: string, payload: UpdateShopPayload, options: UpdateShopOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateShopResponse>(`/api/crm/shops/${id}`, payload, { asJson: true, form: options.form })
}

export { updateShop, type UpdateShopOptions, type UpdateShopPayload, type UpdateShopResponse }
