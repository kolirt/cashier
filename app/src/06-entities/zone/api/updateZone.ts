import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'
import type { LatLng } from '@/07-shared/ui'

import type { Zone } from './types'

type UpdateZonePayload = {
  name: string
  paths: LatLng[][]
  color?: string | null
  delivery_price?: number
  min_order_amount?: number
  free_delivery_from?: number | null
}

type UpdateZoneOptions = {
  form?: ValidationFormSink
}

type UpdateZoneResponse = {
  ok: true
  result: Zone
}

async function updateZone(id: string, payload: UpdateZonePayload, options: UpdateZoneOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateZoneResponse>(`/api/crm/zones/${id}`, payload, { asJson: true, form: options.form })
}

export { updateZone, type UpdateZoneOptions, type UpdateZonePayload, type UpdateZoneResponse }
