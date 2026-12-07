<script lang="ts" setup>
import { PencilIcon, PlusIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'
import { computed } from 'vue'

import {
  type ProductVariation,
  useDeleteProductVariationAction,
  useProductVariationsQuery,
  useToggleProductVariationActiveAction
} from '@/06-entities/product-variation'

import { ActionButton, PrimaryButton, useConfirmModal } from '@/07-shared/ui'
import { formatMoney } from '@/07-shared/utils'

import type { ProductVariationsEditorProps } from '../interface'
import { useVariationModal } from '../model/useVariationModal'

// Variations live on the product edit page: a compact table; create/edit
// happens in a modal (default group).
const props = defineProps<ProductVariationsEditorProps>()

const { confirm } = useConfirmModal()
const { openVariation } = useVariationModal()

const variationsQuery = useProductVariationsQuery(() => ({ page: 1, perPage: 100, product_id: props.productId }))

const deleteVariation = useDeleteProductVariationAction()
const toggleActive = useToggleProductVariationActiveAction()

const items = computed(() => variationsQuery.data.value?.items ?? [])

async function onCreate() {
  await openVariation({ productId: props.productId })
}

async function onEdit(variation: ProductVariation) {
  await openVariation({ productId: props.productId, variation })
}

async function onToggleActive(variation: ProductVariation) {
  await toggleActive.mutateAsync(variation.id)
}

async function onDelete(variation: ProductVariation) {
  const ok = await confirm({
    title: 'Видалення варіації',
    message: `Видалити варіацію за ${formatMoney(variation.price)}? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteVariation.mutateAsync(variation.id)
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="flex items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-lg font-semibold tracking-tight text-slate-900">Варіації</h2>
        <p class="mt-0.5 text-sm text-slate-500">Ціни та коди інтеграцій цього товару.</p>
      </div>

      <PrimaryButton size="sm" :icon="PlusIcon" @click="onCreate">Додати варіацію</PrimaryButton>
    </div>

    <p v-if="variationsQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <p v-else-if="items.length === 0" class="text-sm text-slate-500">
      Варіацій поки немає — додайте першу, щоб товар мав ціну.
    </p>

    <div v-else class="overflow-x-auto">
      <table class="w-full min-w-140 border-collapse text-sm">
        <thead>
          <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
            <th class="py-2.5 pr-4 font-medium">Ціна</th>
            <th class="px-3 py-2.5 font-medium">Frontpad</th>
            <th class="px-3 py-2.5 font-medium">Вага</th>
            <th class="px-3 py-2.5 font-medium">К-сть</th>
            <th class="px-3 py-2.5 font-medium">Порядок</th>
            <th class="px-3 py-2.5 font-medium">Статус</th>
            <th class="px-3 py-2.5 text-right font-medium">Дії</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="variation in items" :key="variation.id" class="border-b border-slate-100">
            <td class="py-3 pr-4 font-medium text-slate-900 tabular-nums">{{ formatMoney(variation.price) }}</td>
            <td class="px-3 py-3 text-slate-500 tabular-nums">{{ variation.frontpad_id ?? '—' }}</td>
            <td class="px-3 py-3 text-slate-500 tabular-nums">{{ variation.weight ?? '—' }}</td>
            <td class="px-3 py-3 text-slate-500 tabular-nums">{{ variation.quantity ?? '—' }}</td>
            <td class="px-3 py-3 text-slate-500 tabular-nums">{{ variation.sort_order }}</td>
            <td class="px-3 py-3">
              <span
                :class="
                  variation.is_active
                    ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                    : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                "
              >
                {{ variation.is_active ? 'Активна' : 'Неактивна' }}
              </span>
            </td>
            <td class="px-3 py-3">
              <div class="flex items-center justify-end gap-1">
                <ActionButton :icon="PencilIcon" variant="primary" @click="onEdit(variation)">
                  Редагувати
                </ActionButton>
                <ActionButton
                  :icon="PowerIcon"
                  :variant="variation.is_active ? 'warning' : 'success'"
                  :loading="toggleActive.isPending.value"
                  @click="onToggleActive(variation)"
                >
                  {{ variation.is_active ? 'Деактивувати' : 'Активувати' }}
                </ActionButton>
                <ActionButton
                  :icon="Trash2Icon"
                  variant="danger"
                  :loading="deleteVariation.isPending.value"
                  @click="onDelete(variation)"
                >
                  Видалити
                </ActionButton>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
