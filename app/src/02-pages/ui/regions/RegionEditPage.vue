<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { RegionForm } from '@/04-features/region/region-form'

import { useRegionQuery } from '@/06-entities/region'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const regionId = computed(() => String(route.params.id))

const regionQuery = useRegionQuery(() => regionId.value)

const region = computed(() => regionQuery.data.value)

const title = computed(() => {
  if (!region.value) return 'Регіон'
  return Object.values(region.value.name)[0] ?? 'Регіон'
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Regions }">До списку регіонів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
    </PageHeader>

    <p v-if="regionQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="region" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <RegionForm :key="region.id + region.updatedAt" :region="region" />
    </div>
  </div>
</template>
