<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { KitchenForm } from '@/04-features/kitchen/kitchen-form'

import { useKitchenQuery } from '@/06-entities/kitchen'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const recordId = computed(() => String(route.params.id))

const recordQuery = useKitchenQuery(() => recordId.value)

const record = computed(() => recordQuery.data.value)

const title = computed(() => {
  if (!record.value) return 'Кухня'
  return record.value.name || 'Кухня'
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Kitchens }">До списку кухонь</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
    </PageHeader>

    <p v-if="recordQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="record" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <KitchenForm :key="record.id + record.updatedAt" :kitchen="record" />
    </div>
  </div>
</template>
