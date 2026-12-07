<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { StreetForm } from '@/04-features/street/street-form'

import { useStreetQuery } from '@/06-entities/street'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const recordId = computed(() => String(route.params.id))

const recordQuery = useStreetQuery(() => recordId.value)

const record = computed(() => recordQuery.data.value)

const title = computed(() => {
  if (!record.value) return 'Вулиця'
  return Object.values(record.value.name)[0] ?? 'Вулиця'
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Streets }">До списку вулиць</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
    </PageHeader>

    <p v-if="recordQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="record" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <StreetForm :key="record.id + record.updatedAt" :street="record" />
    </div>
  </div>
</template>
