<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { DiscountForm } from '@/04-features/discount/discount-form'

import { useDiscountQuery } from '@/06-entities/discount'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const discountId = computed(() => String(route.params.id))

const discountQuery = useDiscountQuery(() => discountId.value)

const discount = computed(() => discountQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Discounts }">До списку акційних цін</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування акційної ціни</h1>
    </PageHeader>

    <p v-if="discountQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="discount" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <DiscountForm :key="discount.id + discount.updatedAt" :discount="discount" @saved="() => {}" />
    </div>
  </div>
</template>
