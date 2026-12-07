<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import { useKitchensQuery } from '@/06-entities/kitchen'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { type Zone, useDeleteZoneAction, useToggleZoneActiveAction, useZonesQuery } from '@/06-entities/zone'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, Select, useConfirmModal } from '@/07-shared/ui'
import { formatMoney } from '@/07-shared/utils'

const PER_PAGE = 15

const DEFAULT_ZONE_COLOR = '#4f46e5'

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
const kitchenFilter = ref<string | null>(null)
const statusFilter = ref<string | null>(null)

watch([search, regionFilter, kitchenFilter, statusFilter, activeShopId], () => {
  page.value = 1
})

// Changing the shop context resets the dependent cascade.
watch(activeShopId, () => {
  regionFilter.value = null
  kitchenFilter.value = null
})
watch(regionFilter, () => {
  kitchenFilter.value = null
})

const regionsQuery = useRegionsQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))
const kitchensQuery = useKitchensQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))

const zonesQuery = useZonesQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  kitchen_id: kitchenFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteZone = useDeleteZoneAction()
const toggleActive = useToggleZoneActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const kitchens = computed(() => kitchensQuery.data.value?.items ?? [])
const items = computed(() => zonesQuery.data.value?.items ?? [])
const meta = computed(() => zonesQuery.data.value?.meta)

const kitchensById = computed(() => new Map(kitchens.value.map((kitchen) => [kitchen.id, kitchen])))

function regionName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

function kitchenLabel(kitchenId: string): string {
  return kitchensById.value.get(kitchenId)?.name ?? '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: regionName(region) })))
const kitchenOptions = computed(() =>
  kitchens.value
    .filter((kitchen) => (regionFilter.value ? kitchen.region_id === regionFilter.value : true))
    .map((kitchen) => ({ value: kitchen.id, label: kitchen.name }))
)

async function onToggleActive(zone: Zone) {
  await toggleActive.mutateAsync(zone.id)
}

async function onDelete(zone: Zone) {
  const ok = await confirm({
    title: 'Видалення зони',
    message: `Видалити зону «${zone.name}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteZone.mutateAsync(zone.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Зони</h1>
        <p class="mt-1 text-sm text-slate-500">
          Зони доставки кухонь магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span>
          із тарифами.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.ZoneCreate }">Додати зону</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за назвою…"
          aria-label="Пошук зон"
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
          v-model="kitchenFilter"
          :options="kitchenOptions"
          placeholder="Всі кухні"
          clearable
          clear-label="Всі кухні"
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
              <th class="px-3 py-2.5 font-medium">Кухня</th>
              <th class="px-3 py-2.5 font-medium">Доставка</th>
              <th class="px-3 py-2.5 font-medium">Мін. замовлення</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="zonesQuery.isPending.value">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">
                {{
                  search || regionFilter || kitchenFilter || statusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Зон поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="zone in items" :key="zone.id" class="border-b border-slate-100">
              <td class="py-3 pr-4">
                <span class="flex items-center gap-2 font-medium text-slate-900">
                  <!-- Zone display color (matches the polygons on the map). -->
                  <span
                    class="size-3 shrink-0 rounded-full"
                    :style="{ backgroundColor: zone.color ?? DEFAULT_ZONE_COLOR }"
                  />
                  {{ zone.name }}
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600">{{ kitchenLabel(zone.kitchen_id) }}</td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ formatMoney(zone.delivery_price) }}</td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ formatMoney(zone.min_order_amount) }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    zone.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ zone.is_active ? 'Активна' : 'Неактивна' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.ZoneEdit, params: { id: zone.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="zone.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(zone)"
                  >
                    {{ zone.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteZone.isPending.value"
                    @click="onDelete(zone)"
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
