<script lang="ts" setup>
import { BadgeCheckIcon, PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'
import { TooltipArrow, TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import { type Client, useClientsQuery, useDeleteClientAction, useToggleClientActiveAction } from '@/06-entities/client'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, Select, useConfirmModal } from '@/07-shared/ui'

const PER_PAGE = 15

const STATUS_OPTIONS = [
  { value: 'active', label: 'Активні' },
  { value: 'inactive', label: 'Неактивні' }
]

const { confirm } = useConfirmModal()

const { activeShopId, activeShop } = useActiveShop()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)
const statusFilter = ref<string | null>(null)

watch([search, statusFilter, activeShopId], () => {
  page.value = 1
})

const clientsQuery = useClientsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteClient = useDeleteClientAction()
const toggleActive = useToggleClientActiveAction()

const items = computed(() => clientsQuery.data.value?.items ?? [])
const meta = computed(() => clientsQuery.data.value?.meta)

function birthDateLabel(client: Client): string {
  if (!client.birth_date) return '—'
  const [year, month, day] = client.birth_date.slice(0, 10).split('-')
  return `${day}.${month}.${year}`
}

async function onToggleActive(client: Client) {
  await toggleActive.mutateAsync(client.id)
}

async function onDelete(client: Client) {
  const ok = await confirm({
    title: 'Видалення клієнта',
    message: `Видалити клієнта «${client.name || client.phone || client.email || client.id}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteClient.mutateAsync(client.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Клієнти</h1>
        <p class="mt-1 text-sm text-slate-500">
          Клієнти магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.ClientCreate }">Додати клієнта</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за іменем, телефоном або email…"
          aria-label="Пошук клієнтів"
          class="h-11 w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
        />

        <Select
          v-model="statusFilter"
          :options="STATUS_OPTIONS"
          placeholder="Всі статуси"
          clearable
          clear-label="Всі статуси"
          class="w-44"
        />
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-160 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Ім'я</th>
              <th class="px-3 py-2.5 font-medium">Телефон</th>
              <th class="px-3 py-2.5 font-medium">Email</th>
              <th class="px-3 py-2.5 font-medium">Дата народж.</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="clientsQuery.isPending.value">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">
                {{ search || statusFilter ? 'Нічого не знайдено за вашими фільтрами.' : 'Клієнтів поки немає.' }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="client in items" :key="client.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ client.name || '—' }}</td>
              <td class="px-3 py-3 text-slate-600">
                <span class="flex items-center gap-1.5">
                  {{ client.phone || '—' }}
                  <TooltipProvider v-if="client.phone && client.phone_verified" :delay-duration="400">
                    <TooltipRoot>
                      <TooltipTrigger as-child>
                        <BadgeCheckIcon :size="15" class="shrink-0 text-emerald-600" aria-label="Телефон підтверджено" />
                      </TooltipTrigger>
                      <TooltipPortal>
                        <TooltipContent :side-offset="6" class="z-50 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-md">
                          Телефон підтверджено
                          <TooltipArrow class="fill-slate-900" :width="8" :height="4" />
                        </TooltipContent>
                      </TooltipPortal>
                    </TooltipRoot>
                  </TooltipProvider>
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600">
                <span class="flex items-center gap-1.5">
                  {{ client.email || '—' }}
                  <TooltipProvider v-if="client.email && client.email_verified" :delay-duration="400">
                    <TooltipRoot>
                      <TooltipTrigger as-child>
                        <BadgeCheckIcon :size="15" class="shrink-0 text-emerald-600" aria-label="Email підтверджено" />
                      </TooltipTrigger>
                      <TooltipPortal>
                        <TooltipContent :side-offset="6" class="z-50 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-md">
                          Email підтверджено
                          <TooltipArrow class="fill-slate-900" :width="8" :height="4" />
                        </TooltipContent>
                      </TooltipPortal>
                    </TooltipRoot>
                  </TooltipProvider>
                </span>
              </td>
              <td class="px-3 py-3 text-slate-500">{{ birthDateLabel(client) }}</td>
              <td class="px-3 py-3">
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-xs font-medium',
                    client.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                  ]"
                >
                  {{ client.is_active ? 'Активний' : 'Неактивний' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton :icon="PencilIcon" variant="primary" :to="{ name: RouteNames.ClientEdit, params: { id: client.id } }">
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="client.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(client)"
                  >
                    {{ client.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton :icon="Trash2Icon" variant="danger" :loading="deleteClient.isPending.value" @click="onDelete(client)">
                    Видалити
                  </ActionButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta && meta.lastPage > 1" class="flex items-center justify-between gap-4 pt-1">
        <p class="text-sm text-slate-500">Сторінка {{ meta.page }} із {{ meta.lastPage }} · всього {{ meta.total }}</p>
        <div class="flex items-center gap-2">
          <PrimaryButton variant="secondary" size="sm" :disabled="meta.page <= 1" @click="page = meta.page - 1">
            Назад
          </PrimaryButton>
          <PrimaryButton variant="secondary" size="sm" :disabled="meta.page >= meta.lastPage" @click="page = meta.page + 1">
            Вперед
          </PrimaryButton>
        </div>
      </div>
    </div>
  </div>
</template>
