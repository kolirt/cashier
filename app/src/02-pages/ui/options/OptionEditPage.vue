<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { OptionForm } from '@/04-features/option/option-form'

import { useOptionQuery } from '@/06-entities/option'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const optionId = computed(() => String(route.params.id))

const optionQuery = useOptionQuery(() => optionId.value)

const option = computed(() => optionQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.CatalogOptions }">До списку опцій</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування опції</h1>
    </PageHeader>

    <p v-if="optionQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="option" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <OptionForm :key="option.id + option.updatedAt" :option="option" @saved="() => {}" />
    </div>
  </div>
</template>
