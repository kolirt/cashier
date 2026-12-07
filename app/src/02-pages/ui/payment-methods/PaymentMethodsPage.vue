<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import {
  type PaymentMethod,
  type PaymentMethodType,
  useDeletePaymentMethodAction,
  usePaymentMethodsQuery,
  useTogglePaymentMethodActiveAction
} from '@/06-entities/payment-method'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, Select, useConfirmModal } from '@/07-shared/ui'

const PER_PAGE = 15

const TYPE_LABELS: Record<PaymentMethodType, string> = {
  cash: 'Готівка',
  card_on_site: 'Карта на сайті',
  wayforpay: 'Wayforpay'
}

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
const statusFilter = ref<string | null>(null)

watch([search, regionFilter, statusFilter, activeShopId], () => {
  page.value = 1
})

// Changing the shop context resets the (now invalid) region filter.
watch(activeShopId, () => {
  regionFilter.value = null
})

const regionsQuery = useRegionsQuery(() => ({ page: 1, perPage: 100, shop_id: activeShopId.value || undefined }))

const paymentMethodsQuery = usePaymentMethodsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deletePaymentMethod = useDeletePaymentMethodAction()
const toggleActive = useTogglePaymentMethodActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const items = computed(() => paymentMethodsQuery.data.value?.items ?? [])
const meta = computed(() => paymentMethodsQuery.data.value?.meta)

const regionsById = computed(() => new Map(regions.value.map((region) => [region.id, region])))

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

function regionLabel(regionId: string): string {
  const region = regionsById.value.get(regionId)
  return region ? localName(region) : '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: localName(region) })))

async function onToggleActive(method: PaymentMethod) {
  await toggleActive.mutateAsync(method.id)
}

async function onDelete(method: PaymentMethod) {
  const ok = await confirm({
    title: 'Видалення способу оплати',
    message: `Видалити спосіб оплати «${localName(method)}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deletePaymentMethod.mutateAsync(method.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Способи оплати</h1>
        <p class="mt-1 text-sm text-slate-500">
          Способи оплати регіонів магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.PaymentMethodCreate }">Додати спосіб</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за назвою…"
          aria-label="Пошук способів оплати"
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
        <table class="w-full min-w-160 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Назва</th>
              <th class="px-3 py-2.5 font-medium">Регіон</th>
              <th class="px-3 py-2.5 font-medium">Тип</th>
              <th class="px-3 py-2.5 font-medium">Порядок</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="paymentMethodsQuery.isPending.value">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-500">
                {{
                  search || regionFilter || statusFilter
                    ? 'Нічого не знайдено за вашими фільтрами.'
                    : 'Способів оплати поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="method in items" :key="method.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ localName(method) }}</td>
              <td class="px-3 py-3 text-slate-600">{{ regionLabel(method.region_id) }}</td>
              <td class="px-3 py-3 text-slate-600">
                {{ TYPE_LABELS[method.type] }}
                <span
                  v-if="method.type === 'wayforpay' && method.wayforpay_config?.is_configured"
                  class="ml-1 rounded-full bg-indigo-50 px-1.5 py-0.5 text-xs font-medium text-indigo-700"
                >
                  налаштовано
                </span>
              </td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ method.sort_order }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    method.is_active
                      ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700'
                      : 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500'
                  "
                >
                  {{ method.is_active ? 'Активний' : 'Неактивний' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.PaymentMethodEdit, params: { id: method.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="method.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(method)"
                  >
                    {{ method.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deletePaymentMethod.isPending.value"
                    @click="onDelete(method)"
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
