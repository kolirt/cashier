<script lang="ts" setup>
import { RouteNames } from '@/07-shared/config'
import { PrimaryButton } from '@/07-shared/ui'
</script>

<template>
  <div class="flex min-h-dvh flex-col items-center justify-center gap-6 bg-slate-50 px-6 text-center">
    <p class="font-display text-7xl font-semibold tracking-tight text-slate-900">404</p>
    <div>
      <h1 class="text-lg font-semibold text-slate-900">Сторінку не знайдено</h1>
      <p class="mt-1 text-sm text-slate-500">Сторінка, яку ви шукаєте, не існує або була переміщена.</p>
    </div>
    <PrimaryButton variant="dark" :to="{ name: RouteNames.Dashboard }">На головну</PrimaryButton>
  </div>
</template>
