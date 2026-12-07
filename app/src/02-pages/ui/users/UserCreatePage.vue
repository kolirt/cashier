<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { UserForm } from '@/04-features/user/user-form'

import type { User } from '@/06-entities/user'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

// After creation, jump straight to the edit screen so grants can be assigned.
function onSaved(user: User) {
  router.push({ name: RouteNames.UserEdit, params: { id: user.id } })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Users }">До списку користувачів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Новий користувач</h1>
      <p class="mt-1 text-sm text-slate-500">Після створення можна буде налаштувати доступи.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <UserForm @saved="onSaved" />
    </div>
  </div>
</template>
