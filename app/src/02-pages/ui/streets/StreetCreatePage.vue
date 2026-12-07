<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { StreetForm } from '@/04-features/street/street-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Streets })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Streets }">До списку вулиць</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова вулиця</h1>
      <p class="mt-1 text-sm text-slate-500">Назви заповнюються мовами магазину обраного міста.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <StreetForm @saved="onSaved" />
    </div>
  </div>
</template>
