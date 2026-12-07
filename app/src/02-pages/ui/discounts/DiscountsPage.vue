<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { computed, ref, watch } from 'vue'

import {
  type Discount,
  useDeleteDiscountAction,
  useDiscountsQuery,
  useToggleDiscountActiveAction
} from '@/06-entities/discount'

import { useProductsQuery } from '@/06-entities/product'

import { useProductVariationsQuery } from '@/06-entities/product-variation'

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

const { confirm } = useConfirmModal()

const { activeShopId, activeShop } = useActiveShop()

const page = ref(1)
const regionFilter = ref<string | null>(null)
const variationFilter = ref<string | null>(null)
const statusFilter = ref<string | null>(null)

watch([regionFilter, variationFilter, statusFilter, activeShopId], () => {
  page.value = 1
})

watch(activeShopId, () => {
  regionFilter.value = null
  variationFilter.value = null
})

watch(regionFilter, () => {
  variationFilter.value = null
})

const regionsQuery = useRegionsQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))

// Reference data of the shop/region — resolves variation labels for the table and filter.
const productsQuery = useProductsQuery(() => ({
  page: 1,
  perPage: 100,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined
}))
const variationsQuery = useProductVariationsQuery(() => ({
  page: 1,
  perPage: 100,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined
}))

const discountsQuery = useDiscountsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined,
  product_variation_id: variationFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteDiscount = useDeleteDiscountAction()
const toggleActive = useToggleDiscountActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const products = computed(() => productsQuery.data.value?.items ?? [])
const variations = computed(() => variationsQuery.data.value?.items ?? [])
const items = computed(() => discountsQuery.data.value?.items ?? [])
const meta = computed(() => discountsQuery.data.value?.meta)

const productsById = computed(() => new Map(products.value.map((product) => [product.id, product])))
const variationsById = computed(() => new Map(variations.value.map((variation) => [variation.id, variation])))

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: localName(region) })))

const variationOptions = computed(() =>
  variations.value.map((variation) => {
    const product = productsById.value.get(variation.product_id)
    const name = product ? localName(product) : `#${variation.id.slice(0, 8)}`
    return { value: variation.id, label: `${name} · ${formatMoney(variation.price)}` }
  })
)

function productLabel(discount: Discount): string {
  const variation = variationsById.value.get(discount.product_variation_id)
  if (!variation) return `#${discount.product_variation_id.slice(0, 8)}`
  const product = productsById.value.get(variation.product_id)
  const name = product ? localName(product) : `#${variation.id.slice(0, 8)}`
  return `${name} · ${formatMoney(variation.price)}`
}

function shortDate(iso: string): string {
  const date = new Date(iso)
  return `${String(date.getDate()).padStart(2, '0')}.${String(date.getMonth() + 1).padStart(2, '0')}`
}

function period(discount: Discount): string {
  if (!discount.start_at && !discount.end_at) return 'безстроково'
  const from = discount.start_at ? shortDate(discount.start_at) : '…'
  const to = discount.end_at ? shortDate(discount.end_at) : '…'
  return `${from} – ${to}`
}

async function onToggleActive(discount: Discount) {
  await toggleActive.mutateAsync(discount.id)
}

async function onDelete(discount: Discount) {
  const ok = await confirm({
    title: 'Видалення акційної ціни',
    message: 'Видалити цю акційну ціну? Цю дію неможливо скасувати.',
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteDiscount.mutateAsync(discount.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Акційні ціни</h1>
        <p class="mt-1 text-sm text-slate-500">
          Акційні ціни на варіації товарів магазину
          <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.DiscountCreate }">Додати акційну ціну</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <Select
          v-model="regionFilter"
          :options="regionOptions"
          placeholder="Всі регіони"
          clearable
          clear-label="Всі регіони"
          class="w-52"
        />

        <Select
          v-model="variationFilter"
          :options="variationOptions"
          placeholder="Всі варіації"
          clearable
          clear-label="Всі варіації"
          class="w-64"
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
              <th class="py-2.5 pr-4 font-medium">Товар / варіація</th>
              <th class="px-3 py-2.5 font-medium">Акційна ціна</th>
              <th class="px-3 py-2.5 font-medium">Період</th>
              <th class="px-3 py-2.5 font-medium">Ліміт</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="discountsQuery.isPending.value">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">
                {{
                  regionFilter || variationFilter || statusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Акційних цін поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="discount in items" :key="discount.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ productLabel(discount) }}</td>
              <td class="px-3 py-3 text-slate-600 tabular-nums">{{ formatMoney(discount.price) }}</td>
              <td class="px-3 py-3 text-slate-500">{{ period(discount) }}</td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ discount.quantity ?? '∞' }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    discount.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ discount.is_active ? 'Активна' : 'Неактивна' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.DiscountEdit, params: { id: discount.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="discount.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(discount)"
                  >
                    {{ discount.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteDiscount.isPending.value"
                    @click="onDelete(discount)"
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
