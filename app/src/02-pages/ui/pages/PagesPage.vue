<script lang="ts" setup>
import { PencilIcon, Trash2Icon } from 'lucide-vue-next'

import { refDebounced } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

import { type Page, useDeletePageAction, usePagesQuery } from '@/06-entities/page'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { ActionButton, PageHeader, PrimaryButton, useConfirmModal } from '@/07-shared/ui'
import { formatDate } from '@/07-shared/utils'

const PER_PAGE = 15

const { confirm } = useConfirmModal()

// Lists are scoped by the global shop context (the switcher in the sidebar).
const { activeShopId, activeShop } = useActiveShop()

const page = ref(1)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)

watch([search, activeShopId], () => {
  page.value = 1
})

const pagesQuery = usePagesQuery(() => ({
  page: page.value,
  perPage: PER_PAGE,
  search: search.value.trim() || undefined,
  shop_id: activeShopId.value || undefined
}))

const deletePage = useDeletePageAction()

const items = computed(() => pagesQuery.data.value?.items ?? [])
const meta = computed(() => pagesQuery.data.value?.meta)

function localTitle(record: Page): string {
  const byDefault = activeShop.value ? record.title[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.title)[0] ?? '—'
}

async function onDelete(record: Page) {
  const ok = await confirm({
    title: 'Видалення сторінки',
    message: `Видалити сторінку «${localTitle(record)}»? Цю дію неможливо скасувати.`,
    confirmText: 'Видалити',
    variant: 'danger'
  })
  if (!ok) return

  await deletePage.mutateAsync(record.id)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Сторінки</h1>
        <p class="mt-1 text-sm text-slate-500">
          Контентні сторінки магазину <span class="font-medium text-slate-700">{{ activeShop?.name ?? '…' }}</span
          >.
        </p>
      </div>

      <PrimaryButton :to="{ name: RouteNames.PageCreate }">Додати сторінку</PrimaryButton>
    </PageHeader>

    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="searchInput"
          type="search"
          placeholder="Пошук за ключем чи назвою…"
          aria-label="Пошук сторінок"
          class="h-11 w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
        />
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-160 border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
              <th class="py-2.5 pr-4 font-medium">Ключ</th>
              <th class="px-3 py-2.5 font-medium">Назва</th>
              <th class="px-3 py-2.5 font-medium">Тип</th>
              <th class="px-3 py-2.5 font-medium">Оновлено</th>
              <th class="px-3 py-2.5 text-right font-medium">Дії</th>
            </tr>
          </thead>

          <tbody v-if="pagesQuery.isPending.value">
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-500">Завантаження…</td>
            </tr>
          </tbody>

          <tbody v-else-if="items.length === 0">
            <tr>
              <td colspan="5" class="py-8 text-center text-slate-500">
                {{ search ? 'Нічого не знайдено за вашим запитом.' : 'Сторінок поки немає.' }}
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr v-for="record in items" :key="record.id" class="border-b border-slate-100">
              <td class="py-2.5 pr-4">
                <span class="font-mono text-xs text-slate-600">{{ record.key }}</span>
              </td>
              <td class="px-3 py-3 font-medium text-slate-900">{{ localTitle(record) }}</td>
              <td class="px-3 py-3">
                <span
                  :class="
                    record.type === 'system'
                      ? 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600'
                      : 'rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700'
                  "
                >
                  {{ record.type === 'system' ? 'Системна' : 'Кастомна' }}
                </span>
              </td>
              <td class="px-3 py-3 text-slate-500 tabular-nums">{{ formatDate(record.updatedAt) }}</td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1">
                  <ActionButton
                    :icon="PencilIcon"
                    variant="primary"
                    :to="{ name: RouteNames.PageEdit, params: { id: record.id } }"
                  >
                    Редагувати
                  </ActionButton>
                  <ActionButton
                    v-if="record.type === 'custom'"
                    :icon="Trash2Icon"
                    variant="danger"
                    :loading="deletePage.isPending.value"
                    @click="onDelete(record)"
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
