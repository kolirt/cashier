<script lang="ts" setup>
import { PhoneIncomingIcon } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'

import { type CallCenterClientAddress, useClientCardQuery, useIncomingCall } from '@/06-entities/call-center'

import { ClientCardPanel } from '@/04-features/call-center/client-card'
import { OperatorCartPanel } from '@/04-features/call-center/operator-cart'

import { useMeQuery } from '@/06-entities/session'

import { useActiveShop } from '@/06-entities/shop'

import { useToast } from '@/07-shared/lib/toast'
import { PageHeader, PrimaryButton, TextButton } from '@/07-shared/ui'

import type { OperatorOrderResult } from '@/06-entities/call-center'

const { activeShopId, activeShop } = useActiveShop()
const meQuery = useMeQuery()
const toast = useToast()

const softphoneLogin = computed(() => meQuery.data.value?.softphone_login ?? null)

const phone = ref('')
const newClientName = ref('')
const selectedAddress = ref<CallCenterClientAddress | null>(null)
const incomingCall = ref<{ phone: string; receivedAt: string } | null>(null)

const { isConnected } = useIncomingCall(softphoneLogin, (payload) => {
  incomingCall.value = payload
})

function acceptCall(): void {
  if (!incomingCall.value) return
  phone.value = incomingCall.value.phone
  incomingCall.value = null
}

function dismissCall(): void {
  incomingCall.value = null
}

const trimmedPhone = computed(() => phone.value.trim())

// Shares the TanStack Query cache with `ClientCardPanel` (identical params) — no
// duplicate request — so this page can read the resolved client id / name for the cart.
const cardQuery = useClientCardQuery(
  () => ({ shop_id: activeShopId.value ?? '', phone: trimmedPhone.value }),
  () => Boolean(activeShopId.value) && trimmedPhone.value.length > 0
)

const clientId = computed(() => cardQuery.data.value?.client?.id ?? null)

// A resolved existing client's name always wins over whatever the operator typed
// while the phone number belonged to someone else.
watch(
  () => cardQuery.data.value?.client,
  (client) => {
    if (client) newClientName.value = client.name ?? ''
  }
)

function onSelectAddress(address: CallCenterClientAddress): void {
  selectedAddress.value = address
}

function onOrderPlaced(order: OperatorOrderResult): void {
  toast.success(`Замовлення ${order.frontpad_number ?? `#${order.id.slice(0, 6)}`} оформлено`)
  selectedAddress.value = null
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-col gap-3">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Кол-центр</h1>
          <p class="mt-1 text-sm text-slate-500">
            Робоче місце оператора · магазин <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span>
          </p>
        </div>

        <div class="flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 shadow-sm">
          <span class="size-2 rounded-full" :class="isConnected ? 'bg-emerald-500' : 'bg-slate-300'" aria-hidden="true" />
          <span v-if="isConnected">наживо</span>
          <span v-else>офлайн</span>
        </div>
      </div>

      <p v-if="!softphoneLogin" class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
        Ваш softphone-логін не налаштований — вхідні дзвінки не надходитимуть. Зверніться до адміністратора.
      </p>
    </PageHeader>

    <div
      v-if="incomingCall"
      role="alert"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 shadow-sm"
    >
      <div class="flex items-center gap-2.5 text-sm font-medium text-indigo-800">
        <PhoneIncomingIcon :size="18" class="animate-pulse" aria-hidden="true" />
        Дзвінок: {{ incomingCall.phone }}
      </div>
      <div class="flex items-center gap-2">
        <PrimaryButton size="sm" @click="acceptCall">Прийняти</PrimaryButton>
        <TextButton size="sm" @click="dismissCall">Приховати</TextButton>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
      <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <ClientCardPanel v-model="phone" v-model:new-client-name="newClientName" :shop-id="activeShopId" @select-address="onSelectAddress" />
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <OperatorCartPanel
          :phone="trimmedPhone"
          :first-name="newClientName"
          :client-id="clientId"
          :prefill-address="selectedAddress"
          @placed="onOrderPlaced"
        />
      </div>
    </div>
  </div>
</template>
