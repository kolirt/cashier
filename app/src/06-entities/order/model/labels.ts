import type { DeliveryType, DiscountSource, OrderReceipt, PaymentStatus, ReceiptType } from '../api'

type BadgeMeta = { label: string; class: string }

// Best-effort mapping of the common lifecycle statuses. `status` is an
// open-ended backend enum — anything unlisted still renders (neutral badge,
// raw value as the label) instead of breaking the UI.
const ORDER_STATUS_META: Record<string, BadgeMeta> = {
  new: { label: 'Нове', class: 'bg-sky-50 text-sky-700' },
  confirmed: { label: 'Підтверджено', class: 'bg-indigo-50 text-indigo-700' },
  cooking: { label: 'Готується', class: 'bg-amber-50 text-amber-700' },
  ready: { label: 'Готове', class: 'bg-teal-50 text-teal-700' },
  delivering: { label: 'В дорозі', class: 'bg-violet-50 text-violet-700' },
  completed: { label: 'Завершено', class: 'bg-emerald-50 text-emerald-700' },
  cancelled: { label: 'Скасовано', class: 'bg-rose-50 text-rose-700' }
}

const PAYMENT_STATUS_META: Record<PaymentStatus, BadgeMeta> = {
  success: { label: 'Оплачено', class: 'bg-emerald-50 text-emerald-700' },
  processing: { label: 'Очікує оплати', class: 'bg-amber-50 text-amber-700' },
  error: { label: 'Помилка оплати', class: 'bg-rose-50 text-rose-700' }
}

const DELIVERY_TYPE_LABELS: Record<DeliveryType, string> = {
  now: 'Зараз',
  preorder: 'Передзамовлення'
}

const DISCOUNT_SOURCE_LABELS: Record<Exclude<DiscountSource, null>, string> = {
  promotion: 'Акція',
  fixed_price: 'Фіксована ціна',
  promocode: 'Промокод',
  manual: 'Вручну'
}

function getOrderStatusMeta(status: string): BadgeMeta {
  return ORDER_STATUS_META[status] ?? { label: status, class: 'bg-slate-100 text-slate-600' }
}

function getPaymentStatusMeta(status: PaymentStatus): BadgeMeta {
  return PAYMENT_STATUS_META[status] ?? { label: status, class: 'bg-slate-100 text-slate-600' }
}

function getDeliveryTypeLabel(type: DeliveryType): string {
  return DELIVERY_TYPE_LABELS[type] ?? type
}

function getDiscountSourceLabel(source: DiscountSource): string | null {
  if (!source) return null
  return DISCOUNT_SOURCE_LABELS[source] ?? source
}

const RECEIPT_TYPE_LABELS: Record<ReceiptType, string> = {
  sell: 'Продаж',
  return: 'Повернення'
}

function getReceiptTypeLabel(type: ReceiptType): string {
  return RECEIPT_TYPE_LABELS[type] ?? type
}

// A receipt is signed (fiscalized) once it has both a uid and the `signed` flag;
// a canceled receipt takes priority over signed for display purposes.
function getReceiptStatusMeta(receipt: OrderReceipt): BadgeMeta {
  if (receipt.canceled) return { label: 'Скасований', class: 'bg-slate-100 text-slate-500' }
  if (receipt.receipt_uid && receipt.signed) return { label: 'Підписаний', class: 'bg-emerald-50 text-emerald-700' }
  return { label: 'Очікує', class: 'bg-amber-50 text-amber-700' }
}

export {
  getDeliveryTypeLabel,
  getDiscountSourceLabel,
  getOrderStatusMeta,
  getPaymentStatusMeta,
  getReceiptStatusMeta,
  getReceiptTypeLabel,
  type BadgeMeta
}
