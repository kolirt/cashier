<script lang="ts" setup>
import { useQueryClient } from '@tanstack/vue-query'
import { refDebounced } from '@vueuse/core'
import { EyeIcon } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'

import { type Order, type PaymentStatus, getOrderStatusMeta, getPaymentStatusMeta, orderKeys, useOrdersQuery, useOrdersRealtime } from '@/06-entities/order'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { ActionButton, PageHeader, PrimaryButton, Select } from '@/07-shared/ui'
import { formatDate, formatMoney } from '@/07-shared/utils'

const PER_PAGE = 20

const STATUS_OPTIONS = [
  { value: 'new', label: 'Нове' },
  { value: 'confirmed', label: 'Підтверджено' },
  { value: 'cooking', label: 'Готується' },
  { value: 'ready', label: 'Готове' },
  { value: 'delivering', label: 'В дорозі' },
  { value: 'completed', label: 'Завершено' },
  { value: 'cancelled', label: 'Скасовано' }
]

const PAYMENT_STATUS_OPTIONS: { value: PaymentStatus; label: string }[] = [
  { value: 'processing', label: 'Очікує оплати' },
  { value: 'success', label: 'Оплачено' },
  { value: 'error', label: 'Помилка оплати' }
]

const { activeShopId, activeShop } = useActiveShop()
const queryClient = useQueryClient()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)
const statusFilter = ref<string | null>(null)
const paymentStatusFilter = ref<string | null>(null)

watch([search, statusFilter, paymentStatusFilter, activeShopId], () => {
  page.value = 1
})

const ordersQuery = useOrdersQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  shop_id: activeShopId.value || undefined,
  status: statusFilter.value || undefined,
  payment_status: paymentStatusFilter.value || undefined,
  search: search.value.trim() || undefined
}))

const items = computed(() => ordersQuery.data.value?.items ?? [])
const meta = computed(() => ordersQuery.data.value?.meta)

// Brief highlight for rows touched by a realtime event, so a live update doesn't
// just silently reshuffle the table.
const highlightedIds = ref<Set<string>>(new Set())

function flashRow(id: string): void {
  highlightedIds.value = new Set(highlightedIds.value).add(id)
  setTimeout(() => {
    const next = new Set(highlightedIds.value)
    next.delete(id)
    highlightedIds.value = next
  }, 2500)
}

const { isConnected } = useOrdersRealtime(activeShopId, async (payload) => {
  await queryClient.invalidateQueries({ queryKey: orderKeys._def })
  flashRow(payload.id)
})

function orderNumber(order: Order): string {
  return order.frontpad.number ?? `#${order.id.slice(0, 8)}`
}

function frontpadLabel(order: Order): string {
  if (order.frontpad.number) return order.frontpad.number
  if (order.frontpad.sending) return 'Надсилається…'
  return '—'
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Замовлення</h1>
        <p class="mt-1 text-sm text-slate-500">
          Замовлення магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span>.
        </p>
      </div>

      <div class="flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 shadow-sm">
        <span
          class="size-2 rounded-full"
          :class="isConnected ? 'bg-emerald-500' : 'bg-slate-300'"
          aria-hidden="true"
        />
        <span v-if="isConnected">наживо</span>
        <span v-else>оновлення кожні 20с</span>
      </div>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за телефоном, іменем, номером…"
          aria-label="Пошук замовлень"
          class="h-11 w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
        />

        <Select
          v-model="statusFilter"
          :options="STATUS_OPTIONS"
          placeholder="Всі статуси"
          clearable
          clear-label="Всі статуси"
          class="w-48"
        />

        <Select
          v-model="paymentStatusFilter"
          :options="PAYMENT_STATUS_OPTIONS"
          placeholder="Всі статуси оплати"
          clearable
          clear-label="Всі статуси оплати"
          class="w-52"
        />
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-220 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">№</th>
              <th class="px-3 py-2.5 font-medium">Клієнт</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 font-medium">Оплата</th>
              <th class="px-3 py-2.5 font-medium">Frontpad</th>
              <th class="px-3 py-2.5 font-medium">Сума</th>
              <th class="px-3 py-2.5 font-medium">Дата</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="ordersQuery.isPending.value">
            <tr>
              <td colspan="8" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="8" class="py-8 text-center text-slate-500">
                {{
                  search || statusFilter || paymentStatusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Замовлень поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr
              v-for="order in items"
              :key="order.id"
              class="border-b border-slate-100 transition-colors duration-700"
              :class="highlightedIds.has(order.id) ? 'bg-indigo-50/70' : ''"
            >
              <td class="py-3 pr-4 font-mono font-medium text-slate-900">{{ orderNumber(order) }}</td>
              <td class="px-3 py-3">
                <p class="font-medium text-slate-900">{{ order.customer.first_name || '—' }}</p>
                <p class="text-xs text-slate-500">{{ order.customer.phone }}</p>
              </td>
              <td class="px-3 py-3">
                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', getOrderStatusMeta(order.status).class]">
                  {{ getOrderStatusMeta(order.status).label }}
                </span>
              </td>
              <td class="px-3 py-3">
                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', getPaymentStatusMeta(order.payment_status).class]">
                  {{ getPaymentStatusMeta(order.payment_status).label }}
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600">{{ frontpadLabel(order) }}</td>
              <td class="px-3 py-3 font-medium text-slate-900 tabular-nums">{{ formatMoney(order.totals.total) }}</td>
              <td class="px-3 py-3 text-slate-500">{{ formatDate(order.createdAt) }}</td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton :icon="EyeIcon" variant="primary" :to="{ name: RouteNames.OrderView, params: { id: order.id } }">
                    Деталі
                  </ActionButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta && meta.lastPage > 1" class="flex items-center justify-between gap-4 pt-1">
        <p class="text-sm text-slate-500">Сторінка {{ meta.page }} із {{ meta.lastPage }} · всього {{ meta.total }}</p>
        <div class="flex items-center gap-2">
          <PrimaryButton variant="secondary" size="sm" :disabled="meta.page <= 1" @click="page = meta.page - 1">
            Назад
          </PrimaryButton>
          <PrimaryButton
            variant="secondary"
            size="sm"
            :disabled="meta.page >= meta.lastPage"
            @click="page = meta.page + 1"
          >
            Вперед
          </PrimaryButton>
        </div>
      </div>
    </div>
  </div>
</template>
