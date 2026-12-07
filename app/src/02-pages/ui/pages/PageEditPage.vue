<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { PageEditorForm } from '@/04-features/page/page-editor'

import { usePageQuery } from '@/06-entities/page'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { BackLink, PageHeader } from '@/07-shared/ui'

const route = useRoute()

const { activeShop } = useActiveShop()

const pageId = computed(() => String(route.params.id))

const pageQuery = usePageQuery(() => pageId.value)

const page = computed(() => pageQuery.data.value)

const title = computed(() => {
  if (!page.value) return ''
  const byDefault = activeShop.value ? page.value.title[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(page.value.title)[0] ?? page.value.key
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Pages }">До списку сторінок</BackLink>
      <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">
          {{ page ? title : 'Редагування сторінки' }}
        </h1>
        <span
          v-if="page"
          :class="
            page.type === 'system'
              ? 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600'
              : 'rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700'
          "
        >
          {{ page.type === 'system' ? 'Системна' : 'Кастомна' }}
        </span>
      </div>
      <p v-if="page" class="mt-1 font-mono text-xs text-slate-400">{{ page.key }}</p>
    </PageHeader>

    <p v-if="pageQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="page" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the editor when the record changes so the form re-seeds fresh defaults -->
      <PageEditorForm :key="page.id + page.updatedAt" :page="page" @saved="() => {}" />
    </div>
  </div>
</template>
