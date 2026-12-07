<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { CategoryForm } from '@/04-features/category/category-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Categories })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Categories }">До списку категорій</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова категорія</h1>
      <p class="mt-1 text-sm text-slate-500">Категорія меню регіону з фото та перекладами.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <CategoryForm @saved="onSaved" />
    </div>
  </div>
</template>
