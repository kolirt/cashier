<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { TagForm } from '@/04-features/tag/tag-form'

import { useTagQuery } from '@/06-entities/tag'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const tagId = computed(() => String(route.params.id))

const tagQuery = useTagQuery(() => tagId.value)

const tag = computed(() => tagQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Tags }">До списку тегів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування тегу</h1>
    </PageHeader>

    <p v-if="tagQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="tag" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <TagForm :key="tag.id + tag.updatedAt" :tag="tag" @saved="() => {}" />
    </div>
  </div>
</template>
