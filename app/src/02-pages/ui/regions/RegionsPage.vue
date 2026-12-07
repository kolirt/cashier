<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import {
  type Region,
  useDeleteRegionAction,
  useRegionsQuery,
  useToggleRegionActiveAction
} from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, Select, useConfirmModal } from '@/07-shared/ui'

const PER_PAGE = 15

const STATUS_OPTIONS = [
  { value: 'active', label: 'Активні' },
  { value: 'inactive', label: 'Неактивні' }
]

const { confirm } = useConfirmModal()

// Lists are scoped by the global shop context (the switcher in the sidebar).
const { activeShopId, activeShop } = useActiveShop()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)
const statusFilter = ref<string | null>(null)

watch([search, statusFilter, activeShopId], () => {
  page.value = 1
})

const regionsQuery = useRegionsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteRegion = useDeleteRegionAction()
const toggleActive = useToggleRegionActiveAction()

const items = computed(() => regionsQuery.data.value?.items ?? [])
const meta = computed(() => regionsQuery.data.value?.meta)

// Region name in the active shop's default locale (fallback: first available value).
function regionName(region: Region): string {
  const byDefaultLocale = activeShop.value ? region.name[activeShop.value.default_language] : undefined
  return byDefaultLocale ?? Object.values(region.name)[0] ?? '—'
}

async function onToggleActive(region: Region) {
  await toggleActive.mutateAsync(region.id)
}

async function onDelete(region: Region) {
  const ok = await confirm({
    title: 'Видалення регіону',
    message: `Видалити регіон «${regionName(region)}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteRegion.mutateAsync(region.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Регіони</h1>
        <p class="mt-1 text-sm text-slate-500">
          Регіони доставки магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.RegionCreate }">Додати регіон</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за назвою…"
          aria-label="Пошук регіонів"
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
        <table class="w-full min-w-140 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Назва</th>
              <th class="px-3 py-2.5 font-medium">Порядок</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="regionsQuery.isPending.value">
            <tr>
              <td colspan="4" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="4" class="py-8 text-center text-slate-500">
                {{ search || statusFilter ? 'Нічого не знайдено за вашими фільтрами.' : 'Регіонів поки немає.' }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="region in items" :key="region.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ regionName(region) }}</td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ region.sort_order }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    region.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ region.is_active ? 'Активний' : 'Неактивний' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.RegionEdit, params: { id: region.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="region.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(region)"
                  >
                    {{ region.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteRegion.isPending.value"
                    @click="onDelete(region)"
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
        <p class="text-sm text-slate-500">Сторінка {{ meta.page }} із {{ meta.lastPage }} · всього {{ meta.total }}</p>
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
