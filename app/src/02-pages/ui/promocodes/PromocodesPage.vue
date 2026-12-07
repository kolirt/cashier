<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import {
  type Promocode,
  type PromocodeType,
  useDeletePromocodeAction,
  usePromocodesQuery,
  useTogglePromocodeActiveAction
} from '@/06-entities/promocode'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, Select, useConfirmModal } from '@/07-shared/ui'
import { formatMoney } from '@/07-shared/utils'

const PER_PAGE = 15

const STATUS_OPTIONS = [
  { value: 'active', label: 'Активні' },
  { value: 'inactive', label: 'Неактивні' }
]

const TYPE_LABELS: Record<PromocodeType, string> = {
  free_delivery: 'Безкоштовна доставка',
  order_discount: 'Знижка на замовлення',
  product_discount: 'Знижка на товари',
  category_discount: 'Знижка на категорії'
}

const { confirm } = useConfirmModal()

const { activeShopId, activeShop } = useActiveShop()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)
const regionFilter = ref<string | null>(null)
const statusFilter = ref<string | null>(null)

watch([search, regionFilter, statusFilter, activeShopId], () => {
  page.value = 1
})

watch(activeShopId, () => {
  regionFilter.value = null
})

const regionsQuery = useRegionsQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))

const promocodesQuery = usePromocodesQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deletePromocode = useDeletePromocodeAction()
const toggleActive = useTogglePromocodeActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const items = computed(() => promocodesQuery.data.value?.items ?? [])
const meta = computed(() => promocodesQuery.data.value?.meta)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: localName(region) })))

function discountLabel(promocode: Promocode): string {
  if (promocode.type === 'free_delivery') return 'доставка 0 ₴'
  if (promocode.percent != null) return `−${promocode.percent}%`
  if (promocode.amount != null) return `−${formatMoney(promocode.amount)}`
  return '—'
}

function usageLabel(promocode: Promocode): string {
  return `${promocode.used} / ${promocode.limit ?? '∞'}`
}

function shortDate(iso: string): string {
  const date = new Date(iso)
  return `${String(date.getDate()).padStart(2, '0')}.${String(date.getMonth() + 1).padStart(2, '0')}`
}

function period(promocode: Promocode): string {
  if (!promocode.started_at && !promocode.expired_at) return 'безстроково'
  const from = promocode.started_at ? shortDate(promocode.started_at) : '…'
  const to = promocode.expired_at ? shortDate(promocode.expired_at) : '…'
  return `${from} – ${to}`
}

async function onToggleActive(promocode: Promocode) {
  await toggleActive.mutateAsync(promocode.id)
}

async function onDelete(promocode: Promocode) {
  const ok = await confirm({
    title: 'Видалення промокоду',
    message: `Видалити промокод «${promocode.code}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deletePromocode.mutateAsync(promocode.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Промокоди</h1>
        <p class="mt-1 text-sm text-slate-500">
          Промокоди магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.PromocodeCreate }">Додати промокод</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за кодом…"
          aria-label="Пошук промокодів"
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
          v-model="statusFilter"
          :options="STATUS_OPTIONS"
          placeholder="Всі статуси"
          clearable
          clear-label="Всі статуси"
          class="w-44"
        />
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-192 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Код</th>
              <th class="px-3 py-2.5 font-medium">Тип</th>
              <th class="px-3 py-2.5 font-medium">Знижка</th>
              <th class="px-3 py-2.5 font-medium">Використано</th>
              <th class="px-3 py-2.5 font-medium">Період</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="promocodesQuery.isPending.value">
            <tr>
              <td colspan="7" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="7" class="py-8 text-center text-slate-500">
                {{
                  search || regionFilter || statusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Промокодів поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="promocode in items" :key="promocode.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-mono font-medium text-slate-900">{{ promocode.code }}</td>
              <td class="px-3 py-3 text-slate-600">{{ TYPE_LABELS[promocode.type] }}</td>
              <td class="px-3 py-3 text-slate-600 tabular-nums">{{ discountLabel(promocode) }}</td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ usageLabel(promocode) }}</td>
              <td class="px-3 py-3 text-slate-500">{{ period(promocode) }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    promocode.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ promocode.is_active ? 'Активний' : 'Неактивний' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.PromocodeEdit, params: { id: promocode.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="promocode.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(promocode)"
                  >
                    {{ promocode.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deletePromocode.isPending.value"
                    @click="onDelete(promocode)"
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
