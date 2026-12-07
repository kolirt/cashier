<script lang="ts" setup>
import { CheckCircle2Icon, MapPinIcon, PhoneIcon, SearchIcon, UserIcon, UserPlusIcon } from 'lucide-vue-next'
import { computed } from 'vue'

import { useClientCardQuery } from '@/06-entities/call-center'

import { type PaymentStatus, getOrderStatusMeta, getPaymentStatusMeta } from '@/06-entities/order'

import { formatDate, formatMoney } from '@/07-shared/utils'

import type { ClientCardPanelEmits, ClientCardPanelProps } from '../interface'

const props = defineProps<ClientCardPanelProps>()
const emit = defineEmits<ClientCardPanelEmits>()

const phone = defineModel<string>({ default: '' })
const newClientName = defineModel<string>('newClientName', { default: '' })

const trimmedPhone = computed(() => phone.value.trim())

const cardQuery = useClientCardQuery(
  () => ({ shop_id: props.shopId ?? '', phone: trimmedPhone.value }),
  () => Boolean(props.shopId) && trimmedPhone.value.length > 0
)

const card = computed(() => cardQuery.data.value ?? null)
const hasSearched = computed(() => trimmedPhone.value.length > 0)

function birthDateLabel(value: string | null): string {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return `${String(date.getDate()).padStart(2, '0')}.${String(date.getMonth() + 1).padStart(2, '0')}.${date.getFullYear()}`
}

function addressLine(address: { street: string | null; house: string | null; flat: string | null }): string {
  const parts = [address.street, address.house ? `буд. ${address.house}` : null, address.flat ? `кв. ${address.flat}` : null]
  return parts.filter(Boolean).join(', ') || 'Адреса без деталей'
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="flex flex-col gap-1.5">
      <label for="call-center-phone" class="text-sm font-medium text-slate-700">Телефон клієнта</label>
      <div class="relative">
        <PhoneIcon :size="15" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400" />
        <input
          id="call-center-phone"
          v-model="phone"
          type="tel"
          placeholder="+380…"
          aria-label="Телефон клієнта"
          class="h-11 w-full rounded-lg border border-slate-300 bg-white pr-3.5 pl-9.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
        />
      </div>
    </div>

    <p v-if="!hasSearched" class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-slate-300 py-8 text-center text-sm text-slate-400">
      <SearchIcon :size="18" aria-hidden="true" />
      Введіть телефон клієнта або прийміть вхідний дзвінок.
    </p>

    <p v-else-if="cardQuery.isPending.value" class="py-8 text-center text-sm text-slate-400">Пошук клієнта…</p>

    <template v-else-if="card">
      <section v-if="card.client" class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4">
        <div class="flex items-start justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
              <UserIcon :size="16" />
            </span>
            <div>
              <p class="font-medium text-slate-900">{{ card.client.name || 'Клієнт без імені' }}</p>
              <p class="text-xs text-slate-500">{{ card.client.email || 'Email не вказано' }}</p>
            </div>
          </div>
          <span
            v-if="card.client.phone_verified"
            class="flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700"
          >
            <CheckCircle2Icon :size="12" /> Верифіковано
          </span>
          <span v-else class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Не верифіковано</span>
        </div>

        <div class="grid grid-cols-2 gap-3 text-sm">
          <div>
            <p class="text-xs text-slate-500">Дата народження</p>
            <p class="text-slate-800">{{ birthDateLabel(card.client.birth_date) }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500">Статус</p>
            <p :class="card.client.is_active ? 'text-emerald-700' : 'text-rose-700'">
              {{ card.client.is_active ? 'Активний' : 'Заблокований' }}
            </p>
          </div>
        </div>

        <p v-if="card.client.note" class="rounded-md bg-slate-50 p-2.5 text-xs text-slate-600">{{ card.client.note }}</p>
      </section>

      <section v-else class="flex flex-col gap-3 rounded-lg border border-dashed border-indigo-300 bg-indigo-50/40 p-4">
        <p class="flex items-center gap-2 text-sm font-medium text-indigo-700">
          <UserPlusIcon :size="16" /> Новий клієнт
        </p>
        <div class="flex flex-col gap-1.5">
          <label for="call-center-new-client-name" class="text-sm font-medium text-slate-700">Ім'я</label>
          <input
            id="call-center-new-client-name"
            v-model="newClientName"
            type="text"
            placeholder="Як звертатись до клієнта"
            aria-label="Ім'я нового клієнта"
            class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
          />
        </div>
      </section>

      <section v-if="card.balances.length > 0" class="flex flex-col gap-2">
        <h3 class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Бонуси</h3>
        <div class="flex flex-wrap gap-2">
          <div
            v-for="balance in card.balances"
            :key="balance.balance_type_id"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2"
          >
            <p class="text-xs text-slate-500">{{ balance.name.uk ?? Object.values(balance.name)[0] ?? balance.code }}</p>
            <p class="text-sm font-semibold text-slate-900 tabular-nums">{{ formatMoney(balance.balance) }}</p>
          </div>
        </div>
      </section>

      <section v-if="card.addresses.length > 0" class="flex flex-col gap-2">
        <h3 class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Адреси</h3>
        <button
          v-for="address in card.addresses"
          :key="address.id"
          type="button"
          class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 bg-white p-2.5 text-left text-sm transition-colors hover:border-indigo-300 hover:bg-indigo-50/50 focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none"
          @click="emit('select-address', address)"
        >
          <MapPinIcon :size="15" class="mt-0.5 shrink-0 text-slate-400" />
          <span class="text-slate-700">{{ addressLine(address) }}</span>
        </button>
      </section>

      <section v-if="card.orders.length > 0" class="flex flex-col gap-2">
        <h3 class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Історія замовлень</h3>
        <div class="overflow-x-auto rounded-lg border border-slate-200">
          <table class="w-full min-w-100 border-collapse text-sm">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <th class="px-3 py-2 font-medium">№</th>
                <th class="px-3 py-2 font-medium">Статус</th>
                <th class="px-3 py-2 font-medium">Оплата</th>
                <th class="px-3 py-2 text-right font-medium">Сума</th>
                <th class="px-3 py-2 font-medium">Дата</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in card.orders" :key="order.id" class="border-b border-slate-100 last:border-0">
                <td class="px-3 py-2 font-mono text-xs font-medium text-slate-900">{{ order.frontpad_number ?? `#${order.id.slice(0, 6)}` }}</td>
                <td class="px-3 py-2">
                  <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', getOrderStatusMeta(order.status).class]">
                    {{ getOrderStatusMeta(order.status).label }}
                  </span>
                </td>
                <td class="px-3 py-2">
                  <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', getPaymentStatusMeta(order.payment_status as PaymentStatus).class]">
                    {{ getPaymentStatusMeta(order.payment_status as PaymentStatus).label }}
                  </span>
                </td>
                <td class="px-3 py-2 text-right font-medium text-slate-900 tabular-nums">{{ formatMoney(order.total) }}</td>
                <td class="px-3 py-2 text-slate-500">{{ formatDate(order.createdAt) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>
