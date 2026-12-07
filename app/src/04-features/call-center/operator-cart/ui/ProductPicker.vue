<script lang="ts" setup>
import { refDebounced } from '@vueuse/core'
import { computed, ref } from 'vue'

import { useCategoriesQuery } from '@/06-entities/category'
import { useProductsQuery } from '@/06-entities/product'

import { Select } from '@/07-shared/ui'

import ProductRow from './ProductRow.vue'

const props = defineProps<{
  shopId: string
  defaultLanguage: string
}>()

const emit = defineEmits<{
  add: [payload: { variationId: string; productName: string; variationLabel: string; unitPrice: number }]
}>()

const PER_PAGE = 12

const categoryId = ref<string | null>(null)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)

const categoriesQuery = useCategoriesQuery(() => ({ shop_id: props.shopId, perPage: 100, is_active: true }))
const categories = computed(() => categoriesQuery.data.value?.items ?? [])

function localName(record: { name: Record<string, string> }): string {
  return record.name[props.defaultLanguage] ?? Object.values(record.name)[0] ?? '—'
}

const categoryOptions = computed(() => categories.value.map((category) => ({ value: category.id, label: localName(category) })))

const productsQuery = useProductsQuery(() => ({
  shop_id: props.shopId,
  category_id: categoryId.value || undefined,
  search: search.value.trim() || undefined,
  perPage: PER_PAGE,
  is_active: true
}))

const products = computed(() => productsQuery.data.value?.items ?? [])
</script>

<template>
  <div class="flex flex-col gap-3">
    <div class="flex flex-wrap items-center gap-2">
      <input
        v-model="searchInput"
        type="search"
        placeholder="Пошук товару…"
        aria-label="Пошук товару"
        class="h-10 min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
      />

      <Select
        v-model="categoryId"
        :options="categoryOptions"
        placeholder="Всі категорії"
        clearable
        clear-label="Всі категорії"
        size="sm"
        class="w-44"
      />
    </div>

    <div class="flex max-h-80 flex-col gap-1.5 overflow-y-auto pr-1">
      <p v-if="productsQuery.isPending.value" class="py-6 text-center text-sm text-slate-400">Завантаження товарів…</p>
      <p v-else-if="products.length === 0" class="py-6 text-center text-sm text-slate-400">Нічого не знайдено.</p>

      <ProductRow
        v-for="product in products"
        :key="product.id"
        :product="product"
        :shop-id="props.shopId"
        :default-language="props.defaultLanguage"
        @add="emit('add', $event)"
      />
    </div>
  </div>
</template>
