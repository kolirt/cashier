<script lang="ts" setup>
import { computed } from 'vue'

import { useMeQuery } from '@/06-entities/session'

const meQuery = useMeQuery()

const user = computed(() => meQuery.data.value)
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">
        З поверненням<span v-if="user">, {{ user.name }}</span>
      </h1>
      <p class="mt-1 text-sm text-slate-500">Це тимчасова головна сторінка. Модулі з’являтимуться тут у міру готовності.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <article
        v-for="card in [
          { label: 'Відкриті зміни', value: '—', hint: 'Очікує модуль змін' },
          { label: 'Продажі за сьогодні', value: '—', hint: 'Очікує модуль продажів' },
          { label: 'Звірка', value: '—', hint: 'Очікує модуль звірки' }
        ]"
        :key="card.label"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
      >
        <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
        <p class="mt-2 font-display text-3xl font-semibold text-slate-900 tabular-nums">{{ card.value }}</p>
        <p class="mt-1 text-xs text-slate-400">{{ card.hint }}</p>
      </article>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <h2 class="text-sm font-semibold text-slate-900">Сесія</h2>
      <dl class="mt-3 grid gap-3 sm:grid-cols-2">
        <div>
          <dt class="text-xs text-slate-500">Ім’я</dt>
          <dd class="text-sm text-slate-900">{{ user?.name ?? '—' }}</dd>
        </div>
        <div>
          <dt class="text-xs text-slate-500">Електронна пошта</dt>
          <dd class="text-sm text-slate-900">{{ user?.email ?? '—' }}</dd>
        </div>
      </dl>
    </div>
  </div>
</template>
