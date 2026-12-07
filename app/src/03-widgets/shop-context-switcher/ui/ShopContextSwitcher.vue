<script lang="ts" setup>
import { CheckIcon, ChevronsUpDownIcon, StoreIcon } from 'lucide-vue-next'
import {
  SelectContent,
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
  SelectPortal,
  SelectRoot,
  SelectTrigger,
  SelectViewport
} from 'reka-ui'
import { computed, watch } from 'vue'

import { setActiveShop, useShopContextStore, useShopsQuery } from '@/06-entities/shop'

// Global shop context switcher: the selected shop scopes every shop-bound
// section (regions, cities, streets, kitchens, zones, delivery/payment...).
const shopsQuery = useShopsQuery({ page: 1, perPage: 100 })
const shops = computed(() => shopsQuery.data.value?.items ?? [])

const { activeShopId } = useShopContextStore()

const activeShop = computed(() => shops.value.find((shop) => shop.id === activeShopId.value) ?? null)

// Keep the context valid: auto-select the first shop when nothing is selected
// or the stored shop no longer exists.
watch(
  shops,
  (list) => {
    if (list.length === 0) return
    if (!activeShopId.value || !list.some((shop) => shop.id === activeShopId.value)) {
      setActiveShop(list[0]!.id)
    }
  },
  { immediate: true }
)

function onSelect(id: unknown) {
  if (typeof id === 'string' && id) setActiveShop(id)
}

function initial(name: string): string {
  return name.trim().charAt(0).toUpperCase() || '?'
}
</script>

<template>
  <div v-if="shops.length > 0" class="border-b border-slate-200 px-3 py-3">
    <SelectRoot :model-value="activeShopId" @update:model-value="onSelect">
      <SelectTrigger
        class="group flex w-full cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-left transition-colors hover:border-indigo-200 hover:bg-indigo-50/60 focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none"
        aria-label="Активний магазин"
      >
        <span
          class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-semibold text-white shadow-sm"
        >
          {{ activeShop ? initial(activeShop.name) : '' }}
          <StoreIcon v-if="!activeShop" :size="16" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block truncate text-sm font-semibold text-slate-900">
            {{ activeShop?.name ?? 'Оберіть магазин' }}
          </span>
          <span class="block truncate text-xs text-slate-500">
            {{ activeShop ? (activeShop.domain ?? 'Магазин Glovo') : 'магазин не обрано' }}
          </span>
        </span>
        <ChevronsUpDownIcon :size="15" class="shrink-0 text-slate-400 transition-colors group-hover:text-indigo-500" />
      </SelectTrigger>

      <SelectPortal>
        <SelectContent
          :side-offset="6"
          body-lock
          position="popper"
          position-strategy="fixed"
          class="z-50 max-h-[min(20rem,var(--reka-popper-available-height))] min-w-(--reka-select-trigger-width) overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10"
        >
          <SelectViewport class="flex flex-col gap-0.5">
            <p class="px-2.5 pt-1.5 pb-1 text-xs font-semibold tracking-wide text-slate-400 uppercase">Магазини</p>
            <SelectItem
              v-for="shop in shops"
              :key="shop.id"
              :value="shop.id"
              class="relative flex cursor-pointer items-center gap-2.5 rounded-lg py-2 pr-9 pl-2.5 outline-none select-none data-[highlighted]:bg-indigo-50"
            >
              <span
                class="flex size-7 shrink-0 items-center justify-center rounded-md bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-semibold text-white"
              >
                {{ initial(shop.name) }}
              </span>
              <span class="min-w-0 flex-1">
                <SelectItemText class="block truncate text-sm font-medium text-slate-900">
                  {{ shop.name }}
                </SelectItemText>
                <span class="block truncate text-xs text-slate-500">{{ shop.domain ?? 'Магазин Glovo' }}</span>
              </span>
              <SelectItemIndicator class="absolute right-2.5 flex size-4 items-center justify-center text-indigo-600">
                <CheckIcon :size="16" stroke-width="2.5" />
              </SelectItemIndicator>
            </SelectItem>
          </SelectViewport>
        </SelectContent>
      </SelectPortal>
    </SelectRoot>
  </div>
</template>
