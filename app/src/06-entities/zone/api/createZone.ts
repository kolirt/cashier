import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'
import type { LatLng } from '@/07-shared/ui'

import type { Zone } from './types'

type CreateZonePayload = {
  kitchen_id: string
  name: string
  paths: LatLng[][]
  color?: string | null
  delivery_price?: number
  min_order_amount?: number
  free_delivery_from?: number | null
  is_active?: boolean
}

type CreateZoneOptions = {
  form?: ValidationFormSink
}

type CreateZoneResponse = {
  ok: true
  result: Zone
}

async function createZone(payload: CreateZonePayload, options: CreateZoneOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateZoneResponse>('/api/crm/zones', payload, { asJson: true, form: options.form })
}

export { createZone, type CreateZoneOptions, type CreateZonePayload, type CreateZoneResponse }
