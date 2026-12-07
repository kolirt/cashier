// The call-center endpoints are operator-facing composites — they don't map 1:1 to a
// single domain entity, so shapes are declared locally rather than imported from the
// `client`/`order` entities (same-layer entities never import each other).

type CallCenterClient = {
  id: string
  shop_id: string
  name: string | null
  phone: string | null
  email: string | null
  birth_date: string | null
  note: string | null
  is_active: boolean
  phone_verified: boolean
}

// Saved delivery address on the client's account (exact shape mirrors an order's address).
type CallCenterClientAddress = {
  id: string
  city_id: string | null
  street: string | null
  house: string | null
  flat: string | null
  porch: string | null
  code: string | null
  floor: string | null
  comment: string | null
}

type CallCenterClientBalance = {
  balance_type_id: string
  code: string
  name: Record<string, string>
  // Kopecks (integer).
  balance: number
}

type CallCenterClientOrder = {
  id: string
  frontpad_number: string | null
  status: string
  payment_status: string
  // Kopecks (integer).
  total: number
  createdAt: string
}

// `client: null` means the phone number is unknown to the shop — the operator is
// starting a new client from scratch.
type ClientCard = {
  phone: string
  client: CallCenterClient | null
  addresses: CallCenterClientAddress[]
  balances: CallCenterClientBalance[]
  orders: CallCenterClientOrder[]
}

type CallCenterCartItem = {
  variation_id: string
  quantity: number
}

type ManualDiscountType = 'sale' | 'personal_sale' | 'sale_amount'

// Mutually exclusive — only one of `sale` / `personal_sale` / `sale_amount` may be set.
// `sale` / `personal_sale` are percentages (1-100); `sale_amount` is in hryvnias (₴), NOT kopecks —
// the backend converts to kopecks itself. `reason` is required by POST /orders, optional on /calc.
type ManualDiscountInput = {
  sale?: number
  personal_sale?: number
  sale_amount?: number
  reason?: string
}

type CartCalcDiscountSource = 'manual' | 'fixed_price' | 'promotion' | 'promocode' | null

type CartCalcResultItem = {
  variation_id: string
  // Kopecks (integer).
  unit_price: number
  quantity: number
  // Kopecks (integer).
  total: number
}

type CartCalcResult = {
  items: CartCalcResultItem[]
  // All amounts in kopecks (integer).
  subtotal: number
  discount: number
  discount_source: CartCalcDiscountSource
  total: number
}

type OperatorOrderDeliveryType = 'now' | 'preorder'

type OperatorOrderAddressInput = {
  city_id?: string
  street?: string
  house?: string
  flat?: string
  porch?: string
  code?: string
  floor?: string
  comment?: string
}

type OperatorOrderCustomerInput = {
  phone: string
  first_name?: string
  email?: string
}

// Result of a placed order — only the fields the operator UI reads back are typed;
// the endpoint actually returns the full Order plus `manual_discount`.
type OperatorOrderResult = {
  id: string
  frontpad_number: string | null
  // Kopecks (integer).
  total: number
  manual_discount: { type: ManualDiscountType; value: number; reason: string } | null
}

export type {
  CallCenterCartItem,
  CallCenterClient,
  CallCenterClientAddress,
  CallCenterClientBalance,
  CallCenterClientOrder,
  CartCalcDiscountSource,
  CartCalcResult,
  CartCalcResultItem,
  ClientCard,
  ManualDiscountInput,
  ManualDiscountType,
  OperatorOrderAddressInput,
  OperatorOrderCustomerInput,
  OperatorOrderDeliveryType,
  OperatorOrderResult
}
