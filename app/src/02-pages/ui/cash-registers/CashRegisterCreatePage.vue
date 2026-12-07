<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { CashRegisterForm } from '@/04-features/cash-register/cash-register-form'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

function onSaved() {
  router.push({ name: RouteNames.CashRegisters })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.CashRegisters }">До списку кас</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова каса</h1>
      <p class="mt-1 text-sm text-slate-500">Реєстратор розрахункових операцій із фіскалізацією через Checkbox.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <CashRegisterForm @saved="onSaved" />
    </div>
  </div>
</template>
