<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { CityForm } from '@/04-features/city/city-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Cities })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Cities }">До списку міст</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нове місто</h1>
      <p class="mt-1 text-sm text-slate-500">Назви заповнюються мовами магазину обраного регіону.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <CityForm @saved="onSaved" />
    </div>
  </div>
</template>
