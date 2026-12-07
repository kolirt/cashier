import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Shop, ShopAuthMethod, ShopSmtpEncryption, ShopType } from './types'

type ShopSmtpConfigPayload = {
  host: string
  port: number
  username?: string
  password?: string
  encryption?: ShopSmtpEncryption
  from_address: string
  from_name?: string
}

// Storefront fields are for web shops only — for type=glovo the backend
// REJECTS domain/auth_methods (422) and defaults languages to ['uk'].
type CreateShopPayload = {
  name: string
  type: ShopType
  domain?: string
  languages?: string[]
  auth_methods?: ShopAuthMethod[]
  smtp_config?: ShopSmtpConfigPayload | null
  is_active?: boolean
}

type CreateShopOptions = {
  form?: ValidationFormSink
}

type CreateShopResponse = {
  ok: true
  result: Shop
}

async function createShop(payload: CreateShopPayload, options: CreateShopOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateShopResponse>('/api/crm/shops', payload, { asJson: true, form: options.form })
}

export {
  createShop,
  type CreateShopOptions,
  type CreateShopPayload,
  type CreateShopResponse,
  type ShopSmtpConfigPayload
}
