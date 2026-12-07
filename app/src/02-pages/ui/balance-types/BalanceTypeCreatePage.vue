<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { BalanceTypeForm } from '@/04-features/balance-type/balance-type-form'

import { RouteNames } from '@/07-shared/config'
import { BackLink, PageHeader } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.BalanceTypes })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.BalanceTypes }">До списку бонусних програм</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова бонусна програма</h1>
      <p class="mt-1 text-sm text-slate-500">Правила нарахування та списання бонусів для регіону.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <BalanceTypeForm @saved="onSaved" />
    </div>
  </div>
</template>
