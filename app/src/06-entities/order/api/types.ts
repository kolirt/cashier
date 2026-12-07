// `status` is an open-ended backend enum — the UI maps known values to Ukrainian
// labels (see model/labels.ts) and falls back to the raw value for anything unknown.
type OrderStatus = string

type PaymentStatus = 'processing' | 'success' | 'error'

type DeliveryType = 'now' | 'preorder'

type DiscountSource = 'promotion' | 'fixed_price' | 'promocode' | 'manual' | null

type OrderCustomer = {
  phone: string
  first_name: string
  email: string | null
}

type OrderGeo = {
  lat: number | null
  lng: number | null
}

type OrderAddress = {
  city_id: string | null
  street: string | null
  house: string | null
  flat: string | null
  porch: string | null
  code: string | null
  floor: string | null
  comment: string | null
}

type OrderDelivery = {
  type: DeliveryType
  date: string | null
  time: string | null
}

type OrderPayment = {
  method_id: string | null
  code: string | null
  name: string | null
}

// All amounts in kopecks (integer).
type OrderTotals = {
  subtotal: number
  discount: number
  delivery_price: number
  certificate_amount: number
  bonus_amount: number
  total: number
}

type OrderFrontpad = {
  id: string | null
  number: string | null
  sending: boolean
  sending_at: string | null
  last_code: string | null
  sent: boolean
}

type OrderProduct = {
  id: string
  product_variation_id: string | null
  product_id: string
  name: string
  unit_price: number
  quantity: number
  total: number
  discount_amount: number
  discount_source: DiscountSource
  discount_source_id: string | null
}

type Order = {
  id: string
  status: OrderStatus
  payment_status: PaymentStatus
  shop_id: string
  region_id: string
  zone_id: string | null
  kitchen_id: string | null
  client_id: string | null
  customer: OrderCustomer
  geo: OrderGeo
  address: OrderAddress
  delivery: OrderDelivery
  payment: OrderPayment
  totals: OrderTotals
  frontpad: OrderFrontpad
  need_receipt: boolean
  auto_confirm: boolean
  person_count: number
  products: OrderProduct[]
  createdAt: string
  updatedAt: string
}

type OrdersListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

type ReceiptType = 'sell' | 'return'

// All amounts in kopecks (integer). `receipt_uid` + `signed` together mark a
// fiscalized receipt; `canceled` marks a voided one.
type OrderReceipt = {
  id: string
  type: ReceiptType
  payment_type: string
  total: number
  discount: number
  receipt_uid: string | null
  signed: boolean
  canceled: boolean
  need_receipt: boolean
  receipt_created_at: string | null
  email_sent_at: string | null
  sms_sent_at: string | null
}

export type {
  DeliveryType,
  DiscountSource,
  Order,
  OrderAddress,
  OrderCustomer,
  OrderDelivery,
  OrderFrontpad,
  OrderGeo,
  OrderPayment,
  OrderProduct,
  OrderReceipt,
  OrdersListMeta,
  OrderStatus,
  OrderTotals,
  PaymentStatus,
  ReceiptType
}
