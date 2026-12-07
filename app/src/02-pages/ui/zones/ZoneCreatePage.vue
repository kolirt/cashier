<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { ZoneForm } from '@/04-features/zone/zone-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Zones })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Zones }">До списку зон</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова зона</h1>
      <p class="mt-1 text-sm text-slate-500">Намалюйте полігони доставки на мапі та вкажіть тарифи.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <ZoneForm @saved="onSaved" />
    </div>
  </div>
</template>
