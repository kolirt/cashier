<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { ShopForm } from '@/04-features/shop/shop-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Shops })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Shops }">До списку магазинів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Новий магазин</h1>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <ShopForm @saved="onSaved" />
    </div>
  </div>
</template>
