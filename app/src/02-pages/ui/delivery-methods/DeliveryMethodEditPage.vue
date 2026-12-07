<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { DeliveryMethodForm } from '@/04-features/delivery-method/delivery-method-form'

import { useDeliveryMethodQuery } from '@/06-entities/delivery-method'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const recordId = computed(() => String(route.params.id))

const recordQuery = useDeliveryMethodQuery(() => recordId.value)

const record = computed(() => recordQuery.data.value)

const title = computed(() => {
  if (!record.value) return 'Спосіб доставки'
  return Object.values(record.value.name)[0] ?? 'Спосіб доставки'
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.DeliveryMethods }">До списку способів доставки</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
    </PageHeader>

    <p v-if="recordQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="record" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <DeliveryMethodForm :key="record.id + record.updatedAt" :deliveryMethod="record" />
    </div>
  </div>
</template>
