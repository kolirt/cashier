<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { IngredientForm } from '@/04-features/ingredient/ingredient-form'

import { useIngredientQuery } from '@/06-entities/ingredient'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const ingredientId = computed(() => String(route.params.id))

const ingredientQuery = useIngredientQuery(() => ingredientId.value)

const ingredient = computed(() => ingredientQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Ingredients }">До списку інгредієнтів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування інгредієнта</h1>
    </PageHeader>

    <p v-if="ingredientQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="ingredient" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <IngredientForm :key="ingredient.id + ingredient.updatedAt" :ingredient="ingredient" @saved="() => {}" />
    </div>
  </div>
</template>
