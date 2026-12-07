<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import {
  getDeliveryTypeLabel,
  getDiscountSourceLabel,
  getOrderStatusMeta,
  getPaymentStatusMeta,
  getReceiptStatusMeta,
  getReceiptTypeLabel,
  useCreateReturnReceiptAction,
  useOrderQuery,
  useOrderReceiptsQuery
} from '@/06-entities/order'

import { RouteNames } from '@/07-shared/config'
import { BackLink, PageHeader, PrimaryButton, useConfirmModal } from '@/07-shared/ui'
import { formatDate, formatMoney } from '@/07-shared/utils'

const route = useRoute()

const orderId = computed(() => String(route.params.id))

const orderQuery = useOrderQuery(() => orderId.value)
const order = computed(() => orderQuery.data.value)

const receiptsQuery = useOrderReceiptsQuery(() => orderId.value)
const receipts = computed(() => receiptsQuery.data.value ?? [])

const createReturnReceipt = useCreateReturnReceiptAction()
const { confirm } = useConfirmModal()

// A return can only be issued once a signed, non-canceled sell-receipt exists.
const canReturn = computed(() =>
  receipts.value.some((receipt) => receipt.type === 'sell' && receipt.receipt_uid && receipt.signed && !receipt.canceled)
)

async function onCreateReturnReceipt() {
  const ok = await confirm({
    title: 'Оформлення повернення',
    message: 'Оформити чек повернення для цього замовлення? Цю дію неможливо скасувати.',
    confirmText: 'Оформити',
    variant: 'danger'
  })
  if (!ok) return

  await createReturnReceipt.mutateAsync(orderId.value)
}

function frontpadStateLabel(): string {
  const frontpad = order.value?.frontpad
  if (!frontpad) return '—'
  if (frontpad.sent && frontpad.number) return `Надіслано, № ${frontpad.number}`
  if (frontpad.sending) return 'Надсилається…'
  if (frontpad.number) return `№ ${frontpad.number}`
  return 'Не надсилалось'
}

function addressLine(): string {
  const address = order.value?.address
  if (!address) return '—'
  const parts = [address.street, address.house].filter(Boolean)
  let line = parts.join(', ')
  if (address.flat) line += `, кв. ${address.flat}`
  if (address.porch) line += `, під. ${address.porch}`
  if (address.floor) line += `, пов. ${address.floor}`
  return line || '—'
}

function deliveryScheduleLabel(): string {
  const delivery = order.value?.delivery
  if (!delivery) return '—'
  if (delivery.type === 'now') return 'Зараз'
  const parts = [delivery.date, delivery.time].filter(Boolean)
  return parts.length > 0 ? parts.join(' ') : '—'
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Orders }">До списку замовлень</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">
        Замовлення {{ order?.frontpad.number ? `№ ${order.frontpad.number}` : `#${orderId.slice(0, 8)}` }}
      </h1>
    </PageHeader>

    <p v-if="orderQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>
    <p v-else-if="!order" class="text-sm text-slate-500">Замовлення не знайдено.</p>

    <template v-else>
      <!-- Status / payment / Frontpad -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-xs font-medium text-slate-500 uppercase">Статус</p>
          <span
            :class="['mt-2 inline-block rounded-full px-2.5 py-1 text-sm font-medium', getOrderStatusMeta(order.status).class]"
          >
            {{ getOrderStatusMeta(order.status).label }}
          </span>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-xs font-medium text-slate-500 uppercase">Оплата</p>
          <span
            :class="[
              'mt-2 inline-block rounded-full px-2.5 py-1 text-sm font-medium',
              getPaymentStatusMeta(order.payment_status).class
            ]"
          >
            {{ getPaymentStatusMeta(order.payment_status).label }}
          </span>
          <p class="mt-2 text-xs text-slate-500">{{ order.payment.name ?? '—' }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-xs font-medium text-slate-500 uppercase">Frontpad</p>
          <p class="mt-2 text-sm font-medium text-slate-900">{{ frontpadStateLabel() }}</p>
          <p v-if="order.frontpad.last_code" class="mt-1 text-xs text-slate-500">Код: {{ order.frontpad.last_code }}</p>
        </div>
      </div>

      <!-- Client + address + delivery -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Клієнт та доставка</h2>

        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
          <div>
            <dt class="text-xs text-slate-500">Ім'я</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.customer.first_name || '—' }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Телефон</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.customer.phone }}</dd>
          </div>
          <div v-if="order.customer.email">
            <dt class="text-xs text-slate-500">Email</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.customer.email }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Тип доставки</dt>
            <dd class="text-sm font-medium text-slate-900">{{ getDeliveryTypeLabel(order.delivery.type) }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Адреса</dt>
            <dd class="text-sm font-medium text-slate-900">{{ addressLine() }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Дата / час доставки</dt>
            <dd class="text-sm font-medium text-slate-900">{{ deliveryScheduleLabel() }}</dd>
          </div>
          <div v-if="order.address.comment">
            <dt class="text-xs text-slate-500">Коментар до адреси</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.address.comment }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Осіб</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.person_count }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Чек потрібен</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.need_receipt ? 'Так' : 'Ні' }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Автопідтвердження</dt>
            <dd class="text-sm font-medium text-slate-900">{{ order.auto_confirm ? 'Так' : 'Ні' }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Створено</dt>
            <dd class="text-sm font-medium text-slate-900">{{ formatDate(order.createdAt) }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Оновлено</dt>
            <dd class="text-sm font-medium text-slate-900">{{ formatDate(order.updatedAt) }}</dd>
          </div>
        </dl>
      </div>

      <!-- Products -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Позиції замовлення</h2>

        <div class="mt-4 overflow-x-auto">
          <table class="w-full min-w-140 border-collapse text-sm">
            <thead>
              <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
                <th class="py-2.5 pr-4 font-medium">Назва</th>
                <th class="px-3 py-2.5 font-medium">Кількість</th>
                <th class="px-3 py-2.5 font-medium">Ціна</th>
                <th class="px-3 py-2.5 font-medium">Сума</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="product in order.products" :key="product.id" class="border-b border-slate-100 last:border-0">
                <td class="py-3 pr-4">
                  <p class="font-medium text-slate-900">{{ product.name }}</p>
                  <span
                    v-if="product.discount_amount > 0 && getDiscountSourceLabel(product.discount_source)"
                    class="mt-1 inline-block rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700"
                  >
                    Знижка: {{ getDiscountSourceLabel(product.discount_source) }}
                  </span>
                </td>
                <td class="px-3 py-3 text-slate-600 tabular-nums">{{ product.quantity }}</td>
                <td class="px-3 py-3 text-slate-600 tabular-nums">{{ formatMoney(product.unit_price) }}</td>
                <td class="px-3 py-3 font-medium text-slate-900 tabular-nums">{{ formatMoney(product.total) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Fiscal receipts -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-base font-semibold text-slate-900">Фіскальні чеки</h2>
          <PrimaryButton
            variant="secondary"
            size="sm"
            :disabled="!canReturn"
            :loading="createReturnReceipt.isPending.value"
            @click="onCreateReturnReceipt"
          >
            Оформити повернення
          </PrimaryButton>
        </div>

        <p v-if="receiptsQuery.isPending.value" class="mt-4 text-sm text-slate-500">Завантаження…</p>

        <p v-else-if="receipts.length === 0" class="mt-4 text-sm text-slate-500">Чеків немає.</p>

        <div v-else class="mt-4 overflow-x-auto">
          <table class="w-full min-w-160 border-collapse text-sm">
            <thead>
              <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
                <th class="py-2.5 pr-4 font-medium">Тип</th>
                <th class="px-3 py-2.5 font-medium">Спосіб оплати</th>
                <th class="px-3 py-2.5 font-medium">Сума</th>
                <th class="px-3 py-2.5 font-medium">Статус</th>
                <th class="px-3 py-2.5 font-medium">Сповіщення</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="receipt in receipts" :key="receipt.id" class="border-b border-slate-100 last:border-0">
                <td class="py-3 pr-4 font-medium text-slate-900">{{ getReceiptTypeLabel(receipt.type) }}</td>
                <td class="px-3 py-3 text-slate-600">{{ receipt.payment_type }}</td>
                <td class="px-3 py-3 text-slate-600 tabular-nums">{{ formatMoney(receipt.total) }}</td>
                <td class="px-3 py-3">
                  <span
                    :class="['rounded-full px-2 py-0.5 text-xs font-medium', getReceiptStatusMeta(receipt).class]"
                  >
                    {{ getReceiptStatusMeta(receipt).label }}
                  </span>
                </td>
                <td class="px-3 py-3">
                  <div class="flex items-center gap-1.5 text-xs text-slate-500">
                    <span v-if="receipt.email_sent_at" class="rounded-full bg-slate-100 px-2 py-0.5">Email надіслано</span>
                    <span v-if="receipt.sms_sent_at" class="rounded-full bg-slate-100 px-2 py-0.5">SMS надіслано</span>
                    <span v-if="!receipt.email_sent_at && !receipt.sms_sent_at">—</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Totals -->
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Розрахунок суми</h2>

        <dl class="mt-4 flex flex-col divide-y divide-slate-100">
          <div class="flex items-center justify-between py-2">
            <dt class="text-sm text-slate-500">Сума товарів</dt>
            <dd class="text-sm font-medium text-slate-900 tabular-nums">{{ formatMoney(order.totals.subtotal) }}</dd>
          </div>
          <div v-if="order.totals.discount > 0" class="flex items-center justify-between py-2">
            <dt class="text-sm text-slate-500">Знижка</dt>
            <dd class="text-sm font-medium text-rose-600 tabular-nums">−{{ formatMoney(order.totals.discount) }}</dd>
          </div>
          <div class="flex items-center justify-between py-2">
            <dt class="text-sm text-slate-500">Доставка</dt>
            <dd class="text-sm font-medium text-slate-900 tabular-nums">{{ formatMoney(order.totals.delivery_price) }}</dd>
          </div>
          <div v-if="order.totals.certificate_amount > 0" class="flex items-center justify-between py-2">
            <dt class="text-sm text-slate-500">Сертифікат</dt>
            <dd class="text-sm font-medium text-rose-600 tabular-nums">−{{ formatMoney(order.totals.certificate_amount) }}</dd>
          </div>
          <div v-if="order.totals.bonus_amount > 0" class="flex items-center justify-between py-2">
            <dt class="text-sm text-slate-500">Бонуси</dt>
            <dd class="text-sm font-medium text-rose-600 tabular-nums">−{{ formatMoney(order.totals.bonus_amount) }}</dd>
          </div>
          <div class="flex items-center justify-between py-3">
            <dt class="text-base font-semibold text-slate-900">До сплати</dt>
            <dd class="text-base font-semibold text-slate-900 tabular-nums">{{ formatMoney(order.totals.total) }}</dd>
          </div>
        </dl>
      </div>
    </template>
  </div>
</template>
