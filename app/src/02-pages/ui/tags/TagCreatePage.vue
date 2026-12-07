<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { TagForm } from '@/04-features/tag/tag-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Tags })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Tags }">До списку тегів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Новий тег</h1>
      <p class="mt-1 text-sm text-slate-500">Тег каталогу регіону з перекладами.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <TagForm @saved="onSaved" />
    </div>
  </div>
</template>
