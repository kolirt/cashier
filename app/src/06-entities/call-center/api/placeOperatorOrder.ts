import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type {
  CallCenterCartItem,
  ManualDiscountInput,
  OperatorOrderAddressInput,
  OperatorOrderCustomerInput,
  OperatorOrderDeliveryType,
  OperatorOrderResult
} from './types'

type PlaceOperatorOrderDeliveryInput = {
  type: OperatorOrderDeliveryType
  date?: string
  time?: string
}

// `manual.reason` is REQUIRED here (unlike the /calc preview) — the backend returns 422
// on `manual.reason` when a manual discount is set without one.
type PlaceOperatorOrderPayload = {
  shop_id: string
  region_id?: string
  items: CallCenterCartItem[]
  customer: OperatorOrderCustomerInput
  payment_method_id: string
  delivery: PlaceOperatorOrderDeliveryInput
  address?: OperatorOrderAddressInput
  lat?: number
  lng?: number
  manual?: ManualDiscountInput & { reason: string }
  promocode?: string
  client_id?: string
  need_receipt?: boolean
  person_count?: number
}

type PlaceOperatorOrderOptions = {
  form?: ValidationFormSink
}

type PlaceOperatorOrderResponse = {
  ok: true
  result: OperatorOrderResult
}

async function placeOperatorOrder(payload: PlaceOperatorOrderPayload, options: PlaceOperatorOrderOptions = {}) {
  const { post } = useHttpRequest()
  return post<PlaceOperatorOrderResponse>('/api/crm/call-center/orders', payload, { asJson: true, form: options.form })
}

export {
  placeOperatorOrder,
  type PlaceOperatorOrderDeliveryInput,
  type PlaceOperatorOrderOptions,
  type PlaceOperatorOrderPayload,
  type PlaceOperatorOrderResponse
}
