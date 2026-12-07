<script lang="ts" setup>
import { ImageIcon, PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import { useCategoriesQuery } from '@/06-entities/category'

import { type Product, useDeleteProductAction, useProductsQuery, useToggleProductActiveAction } from '@/06-entities/product'

import { useRegionsQuery } from '@/06-entities/region'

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
const regionFilter = ref<string | null>(null)
const categoryFilter = ref<string | null>(null)
const statusFilter = ref<string | null>(null)

watch([search, regionFilter, categoryFilter, statusFilter, activeShopId], () => {
  page.value = 1
})

// Changing the shop context resets the dependent cascade.
watch(activeShopId, () => {
  regionFilter.value = null
  categoryFilter.value = null
})
watch(regionFilter, () => {
  categoryFilter.value = null
})

const regionsQuery = useRegionsQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))
const categoriesQuery = useCategoriesQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))

const productsQuery = useProductsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined,
  category_id: categoryFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteProduct = useDeleteProductAction()
const toggleActive = useToggleProductActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const categories = computed(() => categoriesQuery.data.value?.items ?? [])
const items = computed(() => productsQuery.data.value?.items ?? [])
const meta = computed(() => productsQuery.data.value?.meta)

const categoriesById = computed(() => new Map(categories.value.map((category) => [category.id, category])))

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const regionsById = computed(() => new Map(regions.value.map((region) => [region.id, region])))

function regionLabel(regionId: string): string {
  const region = regionsById.value.get(regionId)
  return region ? localName(region) : '—'
}

function categoryLabel(categoryId: string | null): string {
  if (!categoryId) return '—'
  const category = categoriesById.value.get(categoryId)
  return category ? localName(category) : '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: localName(region) })))
const categoryOptions = computed(() =>
  categories.value
    .filter((category) => (regionFilter.value ? category.region_id === regionFilter.value : true))
    .map((category) => ({ value: category.id, label: localName(category) }))
)

async function onToggleActive(product: Product) {
  await toggleActive.mutateAsync(product.id)
}

async function onDelete(product: Product) {
  const ok = await confirm({
    title: 'Видалення товару',
    message: `Видалити товар «${localName(product)}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteProduct.mutateAsync(product.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Товари</h1>
        <p class="mt-1 text-sm text-slate-500">
          Товари каталогу магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.ProductCreate }">Додати товар</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за назвою…"
          aria-label="Пошук товарів"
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
          v-model="categoryFilter"
          :options="categoryOptions"
          placeholder="Всі категорії"
          clearable
          clear-label="Всі категорії"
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
              <th class="px-3 py-2.5 font-medium">Регіон</th>
              <th class="px-3 py-2.5 font-medium">Категорія</th>
              <th class="px-3 py-2.5 font-medium">Порядок</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="productsQuery.isPending.value">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">
                {{
                  search || regionFilter || categoryFilter || statusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Товарів поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="product in items" :key="product.id" class="border-b border-slate-100">
              <td class="py-2.5 pr-4">
                <span class="flex items-center gap-3 font-medium text-slate-900">
                  <span
                    class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                  >
                    <img v-if="product.image" :src="product.image" alt="" class="h-full w-full object-cover" />
                    <ImageIcon v-else :size="16" class="text-slate-300" />
                  </span>
                  {{ localName(product) }}
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600">{{ regionLabel(product.region_id) }}</td>
              <td class="px-3 py-3 text-slate-600">{{ categoryLabel(product.category_id) }}</td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ product.sort_order }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    product.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ product.is_active ? 'Активний' : 'Неактивний' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.ProductEdit, params: { id: product.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="product.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(product)"
                  >
                    {{ product.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteProduct.isPending.value"
                    @click="onDelete(product)"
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
