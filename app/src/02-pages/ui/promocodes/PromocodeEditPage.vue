<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { PromocodeForm } from '@/04-features/promocode/promocode-form'

import { usePromocodeQuery } from '@/06-entities/promocode'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const promocodeId = computed(() => String(route.params.id))

const promocodeQuery = usePromocodeQuery(() => promocodeId.value)

const promocode = computed(() => promocodeQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Promocodes }">До списку промокодів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування промокоду</h1>
    </PageHeader>

    <p v-if="promocodeQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="promocode" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <PromocodeForm :key="promocode.id + promocode.updatedAt" :promocode="promocode" @saved="() => {}" />
    </div>
  </div>
</template>
