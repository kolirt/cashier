<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { PromotionForm } from '@/04-features/promotion/promotion-form'

import { usePromotionQuery } from '@/06-entities/promotion'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const promotionId = computed(() => String(route.params.id))

const promotionQuery = usePromotionQuery(() => promotionId.value)

const promotion = computed(() => promotionQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Promotions }">До списку акцій</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування акції</h1>
    </PageHeader>

    <p v-if="promotionQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="promotion" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <PromotionForm :key="promotion.id + promotion.updatedAt" :promotion="promotion" @saved="() => {}" />
    </div>
  </div>
</template>
