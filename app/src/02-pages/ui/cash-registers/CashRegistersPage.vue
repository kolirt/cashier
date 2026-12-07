<script lang="ts" setup>
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import {
  type CashRegister,
  useCashRegistersQuery,
  useDeleteCashRegisterAction,
  useToggleCashRegisterActiveAction
} from '@/06-entities/cash-register'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, ActionButton, PrimaryButton, Select, useConfirmModal } from '@/07-shared/ui'

const PER_PAGE = 15

const STATUS_OPTIONS = [
  { value: 'active', label: 'Активні' },
  { value: 'inactive', label: 'Неактивні' }
]

const { confirm } = useConfirmModal()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)
const statusFilter = ref<string | null>(null)

watch([search, statusFilter], () => {
  page.value = 1
})

const cashRegistersQuery = useCashRegistersQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  is_active: statusFilter.value === null ? undefined : statusFilter.value === 'active'
}))

const deleteCashRegister = useDeleteCashRegisterAction()
const toggleActive = useToggleCashRegisterActiveAction()

const items = computed(() => cashRegistersQuery.data.value?.items ?? [])
const meta = computed(() => cashRegistersQuery.data.value?.meta)

async function onToggleActive(cashRegister: CashRegister) {
  await toggleActive.mutateAsync(cashRegister.id)
}

async function onDelete(cashRegister: CashRegister) {
  const ok = await confirm({
    title: 'Видалення каси',
    message: `Видалити касу «${cashRegister.name}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteCashRegister.mutateAsync(cashRegister.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Каси</h1>
        <p class="mt-1 text-sm text-slate-500">Реєстратори розрахункових операцій та фіскалізація через Checkbox.</p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.CashRegisterCreate }">Додати касу</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за назвою…"
          aria-label="Пошук кас"
          class="h-11 w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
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
        <table class="w-full min-w-180 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Назва</th>
              <th class="px-3 py-2.5 font-medium">Режим</th>
              <th class="px-3 py-2.5 font-medium">Checkbox</th>
              <th class="px-3 py-2.5 font-medium">Готівка</th>
              <th class="px-3 py-2.5 font-medium">Privat24</th>
              <th class="px-3 py-2.5 font-medium">Статус</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="cashRegistersQuery.isPending.value">
            <tr>
              <td colspan="7" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="7" class="py-8 text-center text-slate-500">
                {{ search || statusFilter ? 'Нічого не знайдено за вашими фільтрами.' : 'Кас поки немає.' }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="cashRegister in items" :key="cashRegister.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ cashRegister.name }}</td>
              <td class="px-3 py-3">
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-xs font-medium',
                    cashRegister.is_production ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700'
                  ]"
                >
                  {{ cashRegister.is_production ? 'Продакшн' : 'Тестова' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-xs font-medium',
                    cashRegister.checkbox_configured ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                  ]"
                >
                  {{ cashRegister.checkbox_configured ? 'Налаштовано' : '—' }}
                </span>
              </td>
              <td class="px-3 py-3 text-slate-600">{{ cashRegister.enable_cash ? 'Так' : 'Ні' }}</td>
              <td class="px-3 py-3">
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-xs font-medium',
                    cashRegister.has_privat24 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                  ]"
                >
                  {{ cashRegister.has_privat24 ? 'Підключено' : '—' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <span
                  :class="[
                    'rounded-full px-2 py-0.5 text-xs font-medium',
                    cashRegister.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                  ]"
                >
                  {{ cashRegister.is_active ? 'Активна' : 'Вимкнена' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.CashRegisterEdit, params: { id: cashRegister.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="PowerIcon"
                    :variant="cashRegister.is_active ? 'warning' : 'success'"
                    :loading="toggleActive.isPending.value"
                    @click="onToggleActive(cashRegister)"
                  >
                    {{ cashRegister.is_active ? 'Деактивувати' : 'Активувати' }}
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteCashRegister.isPending.value"
                    @click="onDelete(cashRegister)"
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
