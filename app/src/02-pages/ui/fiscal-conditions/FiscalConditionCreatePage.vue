<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { FiscalConditionForm } from '@/04-features/fiscal-condition/fiscal-condition-form'

import { RouteNames } from '@/07-shared/config'
import { BackLink, PageHeader } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.FiscalConditions })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.FiscalConditions }">До списку умов фіскалізації</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова умова фіскалізації</h1>
      <p class="mt-1 text-sm text-slate-500">Правило: спосіб оплати × статус Frontpad → каса.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <FiscalConditionForm @saved="onSaved" />
    </div>
  </div>
</template>
