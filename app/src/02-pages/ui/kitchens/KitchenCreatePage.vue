<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { KitchenForm } from '@/04-features/kitchen/kitchen-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Kitchens })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Kitchens }">До списку кухонь</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова кухня</h1>
      <p class="mt-1 text-sm text-slate-500">Виробнича точка регіону з інтеграцією Frontpad.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <KitchenForm @saved="onSaved" />
    </div>
  </div>
</template>
