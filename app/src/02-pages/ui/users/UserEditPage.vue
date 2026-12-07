<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { UserForm } from '@/04-features/user/user-form'
import { UserGrantsEditor } from '@/04-features/user/user-grants-editor'

import { useUserQuery } from '@/06-entities/user'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const userId = computed(() => String(route.params.id))

const userQuery = useUserQuery(() => userId.value)

const user = computed(() => userQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Users }">До списку користувачів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">
        {{ user ? user.name : 'Користувач' }}
      </h1>
      <p v-if="user" class="mt-1 text-sm text-slate-500">{{ user.email }}</p>
    </PageHeader>

    <p v-if="userQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <template v-else-if="user">
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-sm font-semibold text-slate-900">Дані користувача</h2>
        <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
        <UserForm :key="user.id + user.updatedAt" :user="user" />
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-sm font-semibold text-slate-900">Доступи</h2>
        <UserGrantsEditor :user-id="user.id" :is-admin="user.is_admin" />
      </div>
    </template>
  </div>
</template>
