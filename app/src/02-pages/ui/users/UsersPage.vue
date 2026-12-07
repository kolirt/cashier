<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import { useSessionStore } from '@/06-entities/session'
import { type User, useDeleteUserAction, useToggleUserActiveAction, useUsersQuery } from '@/06-entities/user'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, useConfirmModal } from '@/07-shared/ui'
import { formatDate } from '@/07-shared/utils'

const PER_PAGE = 15

const { user: sessionUser } = useSessionStore()
const { confirm } = useConfirmModal()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)

// New search always restarts from the first page.
watch(search, () => {
  page.value = 1
})

const usersQuery = useUsersQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined
}))

const deleteUser = useDeleteUserAction()
const toggleActive = useToggleUserActiveAction()

const items = computed(() => usersQuery.data.value?.items ?? [])
const meta = computed(() => usersQuery.data.value?.meta)

function isSelf(user: User): boolean {
  return user.id === sessionUser.value?.id
}

async function onToggleActive(user: User) {
  await toggleActive.mutateAsync(user.id)
}

async function onDelete(user: User) {
  const ok = await confirm({
    title: 'Видалення користувача',
    message: `Видалити користувача «${user.name}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteUser.mutateAsync(user.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Користувачі</h1>
        <p class="mt-1 text-sm text-slate-500">Облікові записи адміністраторів і їхні доступи.</p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.UserCreate }">Додати користувача</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <input
        v-model="searchInput"
        type="search"
        placeholder="Пошук за іменем або email…"
        aria-label="Пошук користувачів"
        class="h-11 w-full max-w-sm rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
      />

      <div class="overflow-x-auto">
        <table class="w-full min-w-160 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Ім’я</th>
              <th class="px-3 py-2.5 font-medium">Email</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 font-medium">Створено</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="usersQuery.isPending.value">
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-500">
                {{ search ? 'Нічого не знайдено за вашим запитом.' : 'Користувачів поки немає.' }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="user in items" :key="user.id" class="border-b border-slate-100">
              <td class="py-3 pr-4">
                <span class="flex items-center gap-2 font-medium text-slate-900">
                  {{ user.name }}
                  <span
                    v-if="user.is_admin"
                    class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700"
                  >
                    Адмін
                  </span>
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600">{{ user.email }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    user.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ user.is_active ? 'Активний' : 'Неактивний' }}
                </span>
              </td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ formatDate(user.createdAt) }}</td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton :icon="PencilIcon" variant="primary" :to="{ name: RouteNames.UserEdit, params: { id: user.id } }">Редагувати</ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="user.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(user)"
                  >
                    {{ user.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
v-if="!isSelf(user)"
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteUser.isPending.value"
                    @click="onDelete(user)"
                  >
                    Видалити
                  </ActionButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta && meta.lastPage > 1" class="flex items-center justify-between gap-4 pt-1">
        <p class="text-sm text-slate-500">
          Сторінка {{ meta.page }} із {{ meta.lastPage }} · всього {{ meta.total }}
        </p>
        <div class="flex items-center gap-2">
          <PrimaryButton variant="secondary" size="sm" :disabled="meta.page <= 1" @click="page = meta.page - 1">
            Назад
          </PrimaryButton>
          <PrimaryButton
            variant="secondary"
            size="sm"
            :disabled="meta.page >= meta.lastPage"
            @click="page = meta.page + 1"
          >
            Вперед
          </PrimaryButton>
        </div>
      </div>
    </div>
  </div>
</template>
