<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { IngredientForm } from '@/04-features/ingredient/ingredient-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.Ingredients })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Ingredients }">До списку інгредієнтів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Новий інгредієнт</h1>
      <p class="mt-1 text-sm text-slate-500">Інгредієнт каталогу регіону з перекладами та кодами агрегаторів.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <IngredientForm @saved="onSaved" />
    </div>
  </div>
</template>
