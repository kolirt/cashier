<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import {
  type Certificate,
  type CertificateStatus,
  useCertificatesQuery,
  useDeleteCertificateAction,
  useToggleCertificateActiveAction
} from '@/06-entities/certificate'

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

const STATUS_META: Record<CertificateStatus, { label: string; class: string }> = {
  active: { label: 'Активний', class: 'bg-emerald-50 text-emerald-700' },
  redeemed: { label: 'Погашений', class: 'bg-slate-100 text-slate-500' },
  disabled: { label: 'Вимкнений', class: 'bg-amber-50 text-amber-700' }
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

const certificatesQuery = useCertificatesQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined,
  region_id: regionFilter.value || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteCertificate = useDeleteCertificateAction()
const toggleActive = useToggleCertificateActiveAction()

const regions = computed(() => regionsQuery.data.value?.items ?? [])
const items = computed(() => certificatesQuery.data.value?.items ?? [])
const meta = computed(() => certificatesQuery.data.value?.meta)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const regionOptions = computed(() => regions.value.map((region) => ({ value: region.id, label: localName(region) })))

function expiryLabel(certificate: Certificate): string {
  if (!certificate.expires_at) return 'безстроково'
  const date = new Date(certificate.expires_at)
  return `${String(date.getDate()).padStart(2, '0')}.${String(date.getMonth() + 1).padStart(2, '0')}.${date.getFullYear()}`
}

async function onToggleActive(certificate: Certificate) {
  await toggleActive.mutateAsync(certificate.id)
}

async function onDelete(certificate: Certificate) {
  const ok = await confirm({
    title: 'Видалення сертифіката',
    message: `Видалити сертифікат «${certificate.code}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteCertificate.mutateAsync(certificate.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Сертифікати</h1>
        <p class="mt-1 text-sm text-slate-500">
          Подарункові сертифікати магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.CertificateCreate }">Додати сертифікат</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за кодом…"
          aria-label="Пошук сертифікатів"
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
              <th class="py-2.5 pr-4 font-medium">Код</th>
              <th class="px-3 py-2.5 font-medium">Номінал</th>
              <th class="px-3 py-2.5 font-medium">Баланс</th>
              <th class="px-3 py-2.5 font-medium">Діє до</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="certificatesQuery.isPending.value">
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
                    : 'Сертифікатів поки немає.'
                }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="certificate in items" :key="certificate.id" class="border-b border-slate-100">
              <td class="py-3 pr-4">
                <span class="flex items-center gap-2 font-mono font-medium text-slate-900">
                  {{ certificate.code }}
                  <span
                    v-if="certificate.client_id"
                    class="rounded-full bg-indigo-50 px-2 py-0.5 font-sans text-xs font-medium text-indigo-700"
                  >
                    Персональний
                  </span>
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600 tabular-nums">{{ formatMoney(certificate.nominal) }}</td>
              <td class="px-3 py-3 text-slate-600 tabular-nums">{{ formatMoney(certificate.balance) }}</td>
              <td class="px-3 py-3 text-slate-500">{{ expiryLabel(certificate) }}</td>
              <td class="px-3 py-3">
                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', STATUS_META[certificate.status].class]">
                  {{ STATUS_META[certificate.status].label }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.CertificateEdit, params: { id: certificate.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    v-if="certificate.status !== 'redeemed'"
                    :icon="PowerIcon"
                    :variant="certificate.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(certificate)"
                  >
                    {{ certificate.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteCertificate.isPending.value"
                    @click="onDelete(certificate)"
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
