<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { ZoneForm } from '@/04-features/zone/zone-form'

import { useZoneQuery } from '@/06-entities/zone'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const recordId = computed(() => String(route.params.id))

const recordQuery = useZoneQuery(() => recordId.value)

const record = computed(() => recordQuery.data.value)

const title = computed(() => {
  if (!record.value) return 'Зона'
  return record.value.name || 'Зона'
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Zones }">До списку зон</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
    </PageHeader>

    <p v-if="recordQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="record" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <ZoneForm :key="record.id + record.updatedAt" :zone="record" />
    </div>
  </div>
</template>
