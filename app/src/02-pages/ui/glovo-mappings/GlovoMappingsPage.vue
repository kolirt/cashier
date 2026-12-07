<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { PencilIcon, Trash2Icon } from 'lucide-vue-next'

import { computed, watch } from 'vue'

import {
  type AggregatorMapping,
  useAggregatorMappingsQuery,
  useDeleteAggregatorMappingAction,
  useShopAggregatorSettingsQuery,
  useUpdateShopAggregatorSettingsAction
} from '@/06-entities/aggregator-mapping'

import { useProductVariationsQuery } from '@/06-entities/product-variation'

import { useProductsQuery } from '@/06-entities/product'

import { useActiveShop } from '@/06-entities/shop'

import { buildVariationLabelMap, useMappingModal } from '@/04-features/aggregator-mapping/mapping-modal'

import { ActionButton, Form, FormTextField, PageHeader, PrimaryButton, useConfirmModal } from '@/07-shared/ui'

const { confirm } = useConfirmModal()
const { openMapping } = useMappingModal()

const { activeShopId, activeShop } = useActiveShop()

const mappingsQuery = useAggregatorMappingsQuery(() => ({
  aggregator: 'glovo',
  shop_id: activeShopId.value ?? ''
}))

const settingsQuery = useShopAggregatorSettingsQuery(() => activeShopId.value ?? '')

// Catalog queries resolve variation targets to human-readable names.
// perPage is capped at the backend max (100); unresolved targets fall back gracefully.
const productsQuery = useProductsQuery(() => ({ shop_id: activeShopId.value ?? '', perPage: 100 }))
const variationsQuery = useProductVariationsQuery(() => ({ shop_id: activeShopId.value ?? '', perPage: 100 }))

const deleteMapping = useDeleteAggregatorMappingAction()
const updateSettings = useUpdateShopAggregatorSettingsAction()

const mappings = computed(() => mappingsQuery.data.value?.items ?? [])

const variationLabels = computed(() =>
  buildVariationLabelMap(variationsQuery.data.value?.items ?? [], productsQuery.data.value?.items ?? [])
)

// True while the catalog needed to resolve a variation name is still loading.
const isCatalogPending = computed(() => productsQuery.isPending.value || variationsQuery.isPending.value)

type SettingsFormPayload = {
  delivery_code: string
  surcharge_code: string
  service_fee_code: string
  default_product_code: string
}

const settingsForm = useForm<SettingsFormPayload>(
  {
    delivery_code: settingsQuery.data.value?.delivery_code ?? '',
    surcharge_code: settingsQuery.data.value?.surcharge_code ?? '',
    service_fee_code: settingsQuery.data.value?.service_fee_code ?? '',
    default_product_code: settingsQuery.data.value?.default_product_code ?? ''
  },
  {}
)

// The query resolves asynchronously — hydrate the form fields once real data arrives.
watch(
  settingsQuery.data,
  (settings) => {
    if (!settings) return
    settingsForm.payload.delivery_code = settings.delivery_code ?? ''
    settingsForm.payload.surcharge_code = settings.surcharge_code ?? ''
    settingsForm.payload.service_fee_code = settings.service_fee_code ?? ''
    settingsForm.payload.default_product_code = settings.default_product_code ?? ''
  },
  { immediate: true }
)

function targetLabel(mapping: AggregatorMapping): string {
  if (mapping.product_variation_id) {
    // Resolved catalog name when available; otherwise fall back to external code or a short id.
    return (
      variationLabels.value.get(mapping.product_variation_id) ??
      mapping.external_code ??
      `#${mapping.product_variation_id.slice(-6)}`
    )
  }
  return mapping.frontpad_code ? `frontpad: ${mapping.frontpad_code}` : '—'
}

async function onAddMapping() {
  if (!activeShopId.value) return
  await openMapping({ shopId: activeShopId.value })
}

async function onEditMapping(mapping: AggregatorMapping) {
  if (!activeShopId.value) return
  await openMapping({ shopId: activeShopId.value, mapping })
}

async function onDeleteMapping(mapping: AggregatorMapping) {
  const ok = await confirm({
    title: 'Видалення мапінгу',
    message: `Видалити мапінг для коду «${mapping.external_code}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteMapping.mutateAsync(mapping.id)
}

async function onSaveSettings() {
  if (!activeShopId.value) return

  await updateSettings.mutateAsync({
    shopId: activeShopId.value,
    payload: {
      delivery_code: (settingsForm.payload.delivery_code ?? '').trim() || null,
      surcharge_code: (settingsForm.payload.surcharge_code ?? '').trim() || null,
      service_fee_code: (settingsForm.payload.service_fee_code ?? '').trim() || null,
      default_product_code: (settingsForm.payload.default_product_code ?? '').trim() || null
    },
    form: settingsForm
  })
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader>
      <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Коди Glovo</h1>
      <p class="mt-1 text-sm text-slate-500">
        Мапінг магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span>.
      </p>
      <p class="mt-2 max-w-2xl text-sm text-slate-500">
        Мапінг кодів товарів Glovo на внутрішні варіації каталогу або окремі frontpad-коди, а також коди
        службових позицій замовлення (доставка, доплати, збори).
      </p>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <h2 class="text-base font-semibold text-slate-900">Службові позиції</h2>
      <p class="text-sm text-slate-500">
        Frontpad-коди, якими Glovo позначає службові рядки замовлення — вони не привʼязані до товарів каталогу.
      </p>

      <Form :form="settingsForm" @submit="onSaveSettings">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="flex flex-col gap-1.5">
            <FormTextField
              v-model="settingsForm.payload.delivery_code"
              name="delivery_code"
              label="Доставка"
              placeholder="Frontpad-код"
              class="font-mono"
            />
            <p class="text-xs text-slate-400">Код позиції доставки у Frontpad.</p>
          </div>

          <div class="flex flex-col gap-1.5">
            <FormTextField
              v-model="settingsForm.payload.surcharge_code"
              name="surcharge_code"
              label="Доплата за мінімальну суму"
              placeholder="Frontpad-код"
              class="font-mono"
            />
            <p class="text-xs text-slate-400">Код доплати, коли сума замовлення нижча за мінімальну.</p>
          </div>

          <div class="flex flex-col gap-1.5">
            <FormTextField
              v-model="settingsForm.payload.service_fee_code"
              name="service_fee_code"
              label="Сервісний збір"
              placeholder="Frontpad-код"
              class="font-mono"
            />
            <p class="text-xs text-slate-400">Код сервісного збору Glovo.</p>
          </div>

          <div class="flex flex-col gap-1.5">
            <FormTextField
              v-model="settingsForm.payload.default_product_code"
              name="default_product_code"
              label="Товар за замовчуванням"
              placeholder="Frontpad-код"
              class="font-mono"
            />
            <p class="text-xs text-slate-400">Використовується, коли позицію замовлення не вдалося розпізнати.</p>
          </div>
        </div>

        <template #footer>
          <div class="flex justify-end">
            <PrimaryButton type="submit" :loading="updateSettings.isPending.value">Зберегти</PrimaryButton>
          </div>
        </template>
      </Form>
    </div>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-base font-semibold text-slate-900">Мапінг товарів</h2>
        <PrimaryButton @click="onAddMapping">Додати мапінг</PrimaryButton>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-160 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Код Glovo</th>
              <th class="px-3 py-2.5 font-medium">Ціль</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="mappingsQuery.isPending.value">
            <tr>
              <td colspan="3" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="mappingsQuery.isError.value">
            <tr>
              <td colspan="3" class="py-8 text-center text-rose-600">
                Не вдалося завантажити мапінги. Спробуйте оновити сторінку.
              </td>
            </tr>
          </tbody>

          <tbody v-else-if="mappings.length === 0">
            <tr>
              <td colspan="3" class="py-8 text-center text-slate-500">
                Мапінгів поки немає. Додайте перший, щоб звʼязати код Glovo з товаром або frontpad-кодом.
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="mapping in mappings" :key="mapping.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-mono font-medium text-slate-900">{{ mapping.external_code }}</td>
              <td class="px-3 py-3 text-slate-600">
                <span
                  v-if="mapping.product_variation_id && isCatalogPending"
                  class="inline-block h-4 w-40 animate-pulse rounded bg-slate-100"
                  aria-label="Завантаження назви варіації…"
                />
                <span v-else>{{ targetLabel(mapping) }}</span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton :icon="PencilIcon" variant="primary" @click="onEditMapping(mapping)">
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteMapping.isPending.value"
                    @click="onDeleteMapping(mapping)"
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
  </div>
</template>
