<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { DiscountForm } from '@/04-features/discount/discount-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Discounts })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Discounts }">До списку акційних цін</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова акційна ціна</h1>
      <p class="mt-1 text-sm text-slate-500">Тимчасова ціна на варіацію товару регіону.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <DiscountForm @saved="onSaved" />
    </div>
  </div>
</template>
