<script lang="ts" setup>
import { CoinsIcon, MinusIcon, PlusIcon } from 'lucide-vue-next'
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { ClientForm } from '@/04-features/client/client-form'

import { useBalanceAdjustModal } from '@/04-features/client/balance-adjust'

import { useBalanceTypesQuery } from '@/06-entities/balance-type'

import { type ClientBalance, type TransactionType, useClientQuery } from '@/06-entities/client'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { ActionButton, BackLink, PageHeader } from '@/07-shared/ui'
import { formatDate, formatMoney } from '@/07-shared/utils'

const TRANSACTION_TYPE_LABELS: Record<TransactionType, string> = {
  order_reward: 'Нарахування за замовлення',
  manual_credit: 'Ручне нарахування',
  manual_debit: 'Ручне списання',
  checkout_withdraw: 'Списання при замовленні',
  adjustment: 'Коригування'
}

const route = useRoute()

const clientId = computed(() => String(route.params.id))

const clientQuery = useClientQuery(() => clientId.value)
const client = computed(() => clientQuery.data.value)

const { activeShop } = useActiveShop()
const { openBalanceAdjust } = useBalanceAdjustModal()

// Active loyalty programs of the client's shop — so every program is available
// for the first accrual, even before a balance row exists for this client.
const balanceTypesQuery = useBalanceTypesQuery(() => ({
  shop_id: client.value?.shop_id,
  is_active: true,
  perPage: 100
}))
const activeBalanceTypes = computed(() => balanceTypesQuery.data.value?.items ?? [])

const clientBalances = computed(() => client.value?.balances ?? [])
const transactions = computed(() => client.value?.transactions ?? [])

// Merge active programs with the client's existing balances: show every active
// program (0 if no row yet), plus any balance for a since-deactivated program.
const balances = computed<ClientBalance[]>(() => {
  const fromActive = activeBalanceTypes.value.map((type) => {
    const existing = clientBalances.value.find((balance) => balance.balance_type_id === type.id)
    return {
      balance_type_id: type.id,
      code: type.code,
      name: type.name,
      balance: existing?.balance ?? 0
    }
  })

  const activeIds = new Set(activeBalanceTypes.value.map((type) => type.id))
  const orphaned = clientBalances.value.filter((balance) => !activeIds.has(balance.balance_type_id))

  return [...fromActive, ...orphaned]
})

function balanceLabel(balance: ClientBalance): string {
  const byDefault = activeShop.value ? balance.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(balance.name)[0] ?? balance.code
}

function transactionAmountClass(amount: number): string {
  return amount >= 0 ? 'text-emerald-600' : 'text-rose-600'
}

function formatSignedMoney(amount: number): string {
  const formatted = formatMoney(Math.abs(amount))
  return amount >= 0 ? `+${formatted}` : `−${formatted}`
}

async function onCredit(balance: ClientBalance) {
  if (!client.value) return
  await openBalanceAdjust({
    clientId: client.value.id,
    balanceTypeId: balance.balance_type_id,
    balanceName: balanceLabel(balance),
    mode: 'credit'
  })
}

async function onDebit(balance: ClientBalance) {
  if (!client.value) return
  await openBalanceAdjust({
    clientId: client.value.id,
    balanceTypeId: balance.balance_type_id,
    balanceName: balanceLabel(balance),
    mode: 'debit'
  })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Clients }">До списку клієнтів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Картка клієнта</h1>
    </PageHeader>

    <p v-if="clientQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <template v-else-if="client">
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <ClientForm :key="client.id + client.updatedAt" :client="client" @saved="() => {}" />
      </div>

      <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Бонусні рахунки</h2>

        <p v-if="balances.length === 0" class="text-sm text-slate-500">
          У магазині клієнта немає активних бонусних програм.
        </p>

        <ul v-else class="flex flex-col divide-y divide-slate-100">
          <li v-for="balance in balances" :key="balance.balance_type_id" class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
            <div class="flex items-center gap-3">
              <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                <CoinsIcon :size="18" />
              </span>
              <div>
                <p class="text-sm font-medium text-slate-900">{{ balanceLabel(balance) }}</p>
                <p class="text-xs text-slate-400">{{ balance.code }}</p>
              </div>
            </div>

            <div class="flex items-center gap-3">
              <p class="text-sm font-semibold text-slate-900 tabular-nums">{{ formatMoney(balance.balance) }}</p>
              <div class="flex items-center gap-1">
                <ActionButton :icon="PlusIcon" variant="success" @click="onCredit(balance)">Нарахувати</ActionButton>
                <ActionButton :icon="MinusIcon" variant="danger" @click="onDebit(balance)">Списати</ActionButton>
              </div>
            </div>
          </li>
        </ul>
      </div>

      <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Останні транзакції</h2>

        <p v-if="transactions.length === 0" class="text-sm text-slate-500">Транзакцій поки немає.</p>

        <div v-else class="overflow-x-auto">
          <table class="w-full min-w-140 border-collapse text-sm">
            <thead>
              <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
                <th class="py-2.5 pr-4 font-medium">Тип</th>
                <th class="px-3 py-2.5 font-medium">Сума</th>
                <th class="px-3 py-2.5 font-medium">Баланс після</th>
                <th class="px-3 py-2.5 font-medium">Примітка</th>
                <th class="px-3 py-2.5 font-medium">Дата</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="transaction in transactions" :key="transaction.id" class="border-b border-slate-100 last:border-0">
                <td class="py-3 pr-4 text-slate-700">{{ TRANSACTION_TYPE_LABELS[transaction.type] }}</td>
                <td class="px-3 py-3 font-medium tabular-nums" :class="transactionAmountClass(transaction.amount)">
                  {{ formatSignedMoney(transaction.amount) }}
                </td>
                <td class="px-3 py-3 text-slate-600 tabular-nums">{{ formatMoney(transaction.balance_after) }}</td>
                <td class="px-3 py-3 text-slate-500">{{ transaction.note || '—' }}</td>
                <td class="px-3 py-3 text-slate-500">{{ formatDate(transaction.createdAt) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
