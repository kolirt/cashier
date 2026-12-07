<script lang="ts" setup>
import { PencilIcon, Trash2Icon } from 'lucide-vue-next'

import { computed, ref, watch } from 'vue'

import { useCashRegistersQuery } from '@/06-entities/cash-register'

import {
  type FiscalCondition,
  useDeleteFiscalConditionAction,
  useFiscalConditionsQuery
} from '@/06-entities/fiscal-condition'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { ActionButton, PageHeader, PrimaryButton, useConfirmModal } from '@/07-shared/ui'

const PER_PAGE = 15

const { confirm } = useConfirmModal()

const { activeShopId, activeShop } = useActiveShop()

const page = ref(1)

watch(activeShopId, () => {
  page.value = 1
})

const fiscalConditionsQuery = useFiscalConditionsQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  shop_id: activeShopId.value || undefined
}))

const cashRegistersQuery = useCashRegistersQuery({ page: 1, perPage: 100 })

const deleteFiscalCondition = useDeleteFiscalConditionAction()

const items = computed(() => fiscalConditionsQuery.data.value?.items ?? [])
const meta = computed(() => fiscalConditionsQuery.data.value?.meta)

function cashRegisterName(id: string): string {
  return cashRegistersQuery.data.value?.items.find((register) => register.id === id)?.name ?? '—'
}

async function onDelete(condition: FiscalCondition) {
  const ok = await confirm({
    title: 'Видалення умови фіскалізації',
    message: `Видалити умову «${condition.payment_type} → ${condition.frontpad_status}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deleteFiscalCondition.mutateAsync(condition.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Умови фіскалізації</h1>
        <p class="mt-1 text-sm text-slate-500">
          Магазин <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span>
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.FiscalConditionCreate }">Додати умову</PrimaryButton>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <p class="mb-4 text-sm text-slate-500">
        Матриця: спосіб оплати × статус Frontpad → каса, що пробиває чек.
      </p>

      <div class="overflow-x-auto">
        <table class="w-full min-w-160 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Спосіб оплати</th>
              <th class="px-3 py-2.5 font-medium">Frontpad-статус</th>
              <th class="px-3 py-2.5 font-medium">Лише якщо потрібен чек</th>
              <th class="px-3 py-2.5 font-medium">Каса</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="fiscalConditionsQuery.isPending.value">
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-500">Умов фіскалізації поки немає.</td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="condition in items" :key="condition.id" class="border-b border-slate-100">
              <td class="py-3 pr-4 font-medium text-slate-900">{{ condition.payment_type }}</td>
              <td class="px-3 py-3 text-slate-600 tabular-nums">{{ condition.frontpad_status }}</td>
              <td class="px-3 py-3">
                <span
                  v-if="condition.only_if_need_client"
                  class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700"
                >
                  Так
                </span>
                <span v-else class="text-slate-400">Ні</span>
              </td>
              <td class="px-3 py-3 text-slate-600">{{ cashRegisterName(condition.cash_register_id) }}</td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.FiscalConditionEdit, params: { id: condition.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deleteFiscalCondition.isPending.value"
                    @click="onDelete(condition)"
                  >
                    Видалити
                  </ActionButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta && meta.lastPage > 1" class="flex items-center justify-between gap-4 pt-4">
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
