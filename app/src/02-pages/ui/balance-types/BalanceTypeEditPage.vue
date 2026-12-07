<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { BalanceTypeForm } from '@/04-features/balance-type/balance-type-form'

import { useBalanceTypeQuery } from '@/06-entities/balance-type'

import { RouteNames } from '@/07-shared/config'
import { BackLink, PageHeader } from '@/07-shared/ui'

const route = useRoute()

const balanceTypeId = computed(() => String(route.params.id))

const balanceTypeQuery = useBalanceTypeQuery(() => balanceTypeId.value)

const balanceType = computed(() => balanceTypeQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.BalanceTypes }">До списку бонусних програм</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування бонусної програми</h1>
    </PageHeader>

    <p v-if="balanceTypeQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="balanceType" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <BalanceTypeForm :key="balanceType.id + balanceType.updatedAt" :balance-type="balanceType" @saved="() => {}" />
    </div>
  </div>
</template>
