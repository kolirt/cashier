<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { FiscalConditionForm } from '@/04-features/fiscal-condition/fiscal-condition-form'

import { useFiscalConditionQuery } from '@/06-entities/fiscal-condition'

import { RouteNames } from '@/07-shared/config'
import { BackLink, PageHeader } from '@/07-shared/ui'

const route = useRoute()

const fiscalConditionId = computed(() => String(route.params.id))

const fiscalConditionQuery = useFiscalConditionQuery(() => fiscalConditionId.value)

const fiscalCondition = computed(() => fiscalConditionQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.FiscalConditions }">До списку умов фіскалізації</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування умови фіскалізації</h1>
    </PageHeader>

    <p v-if="fiscalConditionQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="fiscalCondition" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <FiscalConditionForm
        :key="fiscalCondition.id + fiscalCondition.updatedAt"
        :fiscal-condition="fiscalCondition"
        @saved="() => {}"
      />
    </div>
  </div>
</template>
