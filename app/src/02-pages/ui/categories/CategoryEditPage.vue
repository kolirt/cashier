<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { CategoryForm } from '@/04-features/category/category-form'

import { useCategoryQuery } from '@/06-entities/category'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const categoryId = computed(() => String(route.params.id))

const categoryQuery = useCategoryQuery(() => categoryId.value)

const category = computed(() => categoryQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Categories }">До списку категорій</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування категорії</h1>
    </PageHeader>

    <p v-if="categoryQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="category" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <CategoryForm :key="category.id + category.updatedAt" :category="category" @saved="() => {}" />
    </div>
  </div>
</template>
