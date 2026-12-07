<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { PaymentMethodForm } from '@/04-features/payment-method/payment-method-form'

import { usePaymentMethodQuery } from '@/06-entities/payment-method'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const recordId = computed(() => String(route.params.id))

const recordQuery = usePaymentMethodQuery(() => recordId.value)

const record = computed(() => recordQuery.data.value)

const title = computed(() => {
  if (!record.value) return 'Спосіб оплати'
  return Object.values(record.value.name)[0] ?? 'Спосіб оплати'
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.PaymentMethods }">До списку способів оплати</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
    </PageHeader>

    <p v-if="recordQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="record" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <PaymentMethodForm :key="record.id + record.updatedAt" :paymentMethod="record" />
    </div>
  </div>
</template>
