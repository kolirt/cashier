<script lang="ts" setup>
import { ChevronDownIcon, PlusIcon } from 'lucide-vue-next'
import { computed, ref } from 'vue'

import type { Product } from '@/06-entities/product'
import { useProductVariationsQuery } from '@/06-entities/product-variation'

import { formatMoney } from '@/07-shared/utils'

const props = defineProps<{
  product: Product
  shopId: string
  defaultLanguage: string
}>()

const emit = defineEmits<{
  add: [payload: { variationId: string; productName: string; variationLabel: string; unitPrice: number }]
}>()

const expanded = ref(false)

const variationsQuery = useProductVariationsQuery(() => ({
  product_id: props.product.id,
  shop_id: props.shopId,
  perPage: 100,
  is_active: true
}))

const variations = computed(() => variationsQuery.data.value?.items ?? [])

const productName = computed(() => props.product.name[props.defaultLanguage] ?? Object.values(props.product.name)[0] ?? '—')

function variationLabel(variation: { weight: number | null; quantity: number | null }): string {
  if (variation.weight) return `${variation.weight} г`
  if (variation.quantity) return `${variation.quantity} шт`
  return 'Стандарт'
}

function onAdd(variation: { id: string; price: number; weight: number | null; quantity: number | null }): void {
  emit('add', {
    variationId: variation.id,
    productName: productName.value,
    variationLabel: variationLabel(variation),
    unitPrice: variation.price
  })
}
</script>

<template>
  <div class="rounded-lg border border-slate-200">
    <button
      type="button"
      class="flex w-full min-h-11 cursor-pointer items-center justify-between gap-2 px-3 py-2 text-left transition-colors hover:bg-slate-50"
      @click="expanded = !expanded"
      :aria-expanded="expanded"
    >
      <span class="truncate text-sm font-medium text-slate-900">{{ productName }}</span>
      <ChevronDownIcon
        :size="16"
        class="shrink-0 text-slate-400 transition-transform duration-150"
        :class="expanded ? 'rotate-180' : ''"
        aria-hidden="true"
      />
    </button>

    <div v-if="expanded" class="flex flex-col gap-1 border-t border-slate-100 p-2">
      <p v-if="variationsQuery.isPending.value" class="px-2 py-2 text-xs text-slate-400">Завантаження варіацій…</p>
      <p v-else-if="variations.length === 0" class="px-2 py-2 text-xs text-slate-400">Варіацій немає.</p>

      <div
        v-for="variation in variations"
        :key="variation.id"
        class="flex min-h-11 items-center justify-between gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50"
      >
        <div class="flex min-w-0 flex-col">
          <span class="truncate text-sm text-slate-700">{{ variationLabel(variation) }}</span>
          <span class="text-xs text-slate-500 tabular-nums">{{ formatMoney(variation.price) }}</span>
        </div>

        <button
          type="button"
          :aria-label="`Додати ${productName} — ${variationLabel(variation)}`"
          class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 transition-colors hover:bg-indigo-100 focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none active:scale-95"
          @click="onAdd(variation)"
        >
          <PlusIcon :size="16" />
        </button>
      </div>
    </div>
  </div>
</template>
