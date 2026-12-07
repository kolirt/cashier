<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import { useCitiesQuery } from '@/06-entities/city'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { type Street, useDeleteStreetAction, useStreetsQuery, useToggleStreetActiveAction } from '@/06-entities/street'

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
const regionFilter = ref<string | null>(null)
const cityFilter = ref<string | null>(null)
const statusFilter = ref<string | null>(null)

watch([search, regionFilter, cityFilter, statusFilter, activeShopId], () => {
  page.value = 1
})

// Changing the shop context resets the dependent cascade.
watch(activeShopId, () => {
  regionFilter.value = null
  cityFilter.value = null
})
watch(regionFilter, () => {
  cityFilter.value = null
})

const regionsQuery = useRegionsQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))
const citiesQuery = useCitiesQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))

const streetsQuery = useStreetsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  city_id: cityFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteStreet = useDeleteStreetAction()
const toggleActive = useToggleStreetActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const cities = computed(() => citiesQuery.data.value?.items ?? [])
const items = computed(() => streetsQuery.data.value?.items ?? [])
const meta = computed(() => streetsQuery.data.value?.meta)

const citiesById = computed(() => new Map(cities.value.map((city) => [city.id, city])))

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

function cityLabel(cityId: string): string {
  const city = citiesById.value.get(cityId)
  return city ? localName(city) : '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: localName(region) })))
const cityOptions = computed(() =>
  cities.value
    .filter((city) => (regionFilter.value ? city.region_id === regionFilter.value : true))
    .map((city) => ({ value: city.id, label: localName(city) }))
)

async function onToggleActive(street: Street) {
  await toggleActive.mutateAsync(street.id)
}

async function onDelete(street: Street) {
  const ok = await confirm({
    title: 'Видалення вулиці',
    message: `Видалити вулицю «${localName(street)}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteStreet.mutateAsync(street.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Вулиці</h1>
        <p class="mt-1 text-sm text-slate-500">
          Вулиці міст магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.StreetCreate }">Додати вулицю</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за назвою…"
          aria-label="Пошук вулиць"
          class="h-11 w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
        />

        <Select
          v-model="regionFilter"
          :options="regionOptions"
          placeholder="Всі регіони"
          clearable
          clear-label="Всі регіони"
          class="w-52"
        />

        <Select
          v-model="cityFilter"
          :options="cityOptions"
          placeholder="Всі міста"
          clearable
          clear-label="Всі міста"
          class="w-52"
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
              <th class="py-2.5 pr-4 font-medium">Назва</th>
              <th class="px-3 py-2.5 font-medium">Місто</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="streetsQuery.isPending.value">
            <tr>
              <td colspan="4" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="4" class="py-8 text-center text-slate-500">
                {{
                  search || regionFilter || cityFilter || statusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Вулиць поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="street in items" :key="street.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ localName(street) }}</td>
              <td class="px-3 py-3 text-slate-600">{{ cityLabel(street.city_id) }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    street.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ street.is_active ? 'Активна' : 'Неактивна' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.StreetEdit, params: { id: street.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="street.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(street)"
                  >
                    {{ street.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteStreet.isPending.value"
                    @click="onDelete(street)"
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
