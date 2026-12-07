<script lang="ts" setup>
import { RefreshCwIcon } from 'lucide-vue-next'

import { HttpRequestError } from '@/07-shared/lib/http-request'
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'

import {
  useCashRegisterQuery,
  usePrivat24BalancesQuery,
  usePrivat24TransactionsQuery
} from '@/06-entities/cash-register'

import { CashRegisterForm } from '@/04-features/cash-register/cash-register-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink, PrimaryButton } from '@/07-shared/ui'
import { formatDate } from '@/07-shared/utils'

const route = useRoute()

const cashRegisterId = computed(() => String(route.params.id))

const cashRegisterQuery = useCashRegisterQuery(() => cashRegisterId.value)

const cashRegister = computed(() => cashRegisterQuery.data.value)

// Lazy load: Privat24 data is fetched only once the merchant asks for it via the button below.
const privat24Enabled = ref(false)

const balancesQuery = usePrivat24BalancesQuery(cashRegisterId, privat24Enabled)
const transactionsQuery = usePrivat24TransactionsQuery(cashRegisterId, privat24Enabled)

const balances = computed(() => balancesQuery.data.value?.balances ?? [])
const transactions = computed(() => transactionsQuery.data.value?.transactions ?? [])

const privat24IsPending = computed(() => balancesQuery.isFetching.value || transactionsQuery.isFetching.value)

function privat24ErrorMessage(error: unknown): string {
  if (error instanceof HttpRequestError && error.status === 422) {
    return 'Каса не підключена до Privat24.'
  }
  return 'Не вдалося отримати дані Privat24. Спробуйте ще раз.'
}

const privat24Error = computed(() => {
  const error = balancesQuery.error.value ?? transactionsQuery.error.value
  return error ? privat24ErrorMessage(error) : null
})

function onRefreshPrivat24() {
  privat24Enabled.value = true
  if (privat24Enabled.value) {
    void balancesQuery.refetch()
    void transactionsQuery.refetch()
  }
}

function formatAmount(amount: number, currency: string): string {
  try {
    return new Intl.NumberFormat('uk-UA', { style: 'currency', currency }).format(amount)
  } catch {
    return `${amount} ${currency}`
  }
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.CashRegisters }">До списку кас</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування каси</h1>
    </PageHeader>

    <p v-if="cashRegisterQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <template v-else-if="cashRegister">
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <CashRegisterForm :key="cashRegister.id + cashRegister.updatedAt" :cash-register="cashRegister" @saved="() => {}" />
      </div>

      <div v-if="cashRegister.has_privat24" class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Privat24</h2>
            <p class="mt-1 text-sm text-slate-500">Баланси та останні транзакції (кешовані дані).</p>
          </div>
          <PrimaryButton variant="secondary" :icon="RefreshCwIcon" :loading="privat24IsPending" @click="onRefreshPrivat24">
            Оновити баланси
          </PrimaryButton>
        </div>

        <p v-if="!privat24Enabled" class="text-sm text-slate-400">Натисніть «Оновити баланси», щоб завантажити дані.</p>

        <p v-else-if="privat24Error" class="text-sm text-amber-700">{{ privat24Error }}</p>

        <template v-else>
          <div v-if="balances.length === 0 && !privat24IsPending" class="text-sm text-slate-500">Баланси відсутні.</div>

          <div v-else class="flex flex-col gap-2">
            <div
              v-for="balance in balances"
              :key="balance.account"
              class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-3"
            >
              <div>
                <p class="text-sm font-medium text-slate-900">{{ balance.account }}</p>
                <p class="text-xs text-slate-500">{{ balance.currency }}</p>
              </div>
              <p class="text-sm font-medium text-slate-900 tabular-nums">{{ formatAmount(balance.balance, balance.currency) }}</p>
            </div>
          </div>

          <div v-if="transactions.length > 0" class="flex flex-col gap-2">
            <p class="text-xs font-medium text-slate-500 uppercase">Останні транзакції</p>
            <div class="overflow-x-auto">
              <table class="w-full min-w-140 border-collapse text-sm">
                <thead>
                  <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
                    <th class="py-2 pr-3 font-medium">Дата</th>
                    <th class="px-3 py-2 font-medium">Опис</th>
                    <th class="px-3 py-2 text-right font-medium">Сума</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="transaction in transactions" :key="transaction.id" class="border-b border-slate-100">
                    <td class="py-2 pr-3 text-slate-500">{{ formatDate(transaction.date) }}</td>
                    <td class="px-3 py-2 text-slate-700">{{ transaction.description }}</td>
                    <td class="px-3 py-2 text-right font-medium text-slate-900 tabular-nums">
                      {{ formatAmount(transaction.amount, transaction.currency) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </template>
      </div>
    </template>
  </div>
</template>
