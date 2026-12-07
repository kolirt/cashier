<script lang="ts" setup>
import { computed, reactive, watch } from 'vue'

import { getActionLabel, getSectionLabel, usePermissionsQuery } from '@/06-entities/permission'

import { type UserGrantScope, useSaveUserGrantsAction, useUserGrantsQuery } from '@/06-entities/user'

import { useToast } from '@/07-shared/lib/toast'
import { Checkbox, PrimaryButton, Select, type SelectOption } from '@/07-shared/ui'

import type { UserGrantsEditorProps } from '../interface'

const props = withDefaults(defineProps<UserGrantsEditorProps>(), {
  isAdmin: false
})

const toast = useToast()

const permissionsQuery = usePermissionsQuery()
const grantsQuery = useUserGrantsQuery(() => props.userId)
const saveGrants = useSaveUserGrantsAction()

// Canonical column order; only actions that exist in the reference are rendered.
const ACTION_ORDER = ['view', 'create', 'update', 'delete', 'use']

// Scoped grants (specific shops/regions) need an id picker — until it exists,
// only the «all» scope is selectable.
const SCOPE_OPTIONS: SelectOption[] = [
  { value: 'all', label: 'Всі' },
  { value: 'shops', label: 'Магазини', disabled: true },
  { value: 'regions', label: 'Регіони', disabled: true }
]

const sections = computed(() => permissionsQuery.data.value?.sections ?? [])

const actionColumns = computed(() => {
  const available = new Set(sections.value.flatMap((section) => section.actions))
  return ACTION_ORDER.filter((action) => available.has(action))
})

// Matrix state keyed `${section}:${action}` → { enabled, scope }.
type Cell = { enabled: boolean; scope: UserGrantScope }

const cells = reactive<Record<string, Cell>>({})

function cellKey(section: string, action: string): string {
  return `${section}:${action}`
}

// Ensure a cell exists for every section × action from the reference.
watch(
  sections,
  (next) => {
    for (const section of next) {
      for (const action of section.actions) {
        const key = cellKey(section.section, action)
        if (!cells[key]) cells[key] = { enabled: false, scope: 'all' }
      }
    }
  },
  { immediate: true }
)

// Apply the saved grants whenever they (re)load.
watch(
  () => grantsQuery.data.value,
  (grants) => {
    if (!grants) return

    for (const cell of Object.values(cells)) {
      cell.enabled = false
      cell.scope = 'all'
    }

    for (const grant of grants) {
      const key = cellKey(grant.section, grant.action)
      if (!cells[key]) cells[key] = { enabled: false, scope: 'all' }
      cells[key].enabled = true
      cells[key].scope = grant.scope
    }
  },
  { immediate: true }
)

const isLoading = computed(() => permissionsQuery.isPending.value || grantsQuery.isPending.value)

async function onSave() {
  const grants = Object.entries(cells)
    .filter(([, cell]) => cell.enabled)
    .map(([key, cell]) => {
      const [section, action] = key.split(':')
      return cell.scope === 'all'
        ? { section: section ?? '', action: action ?? '', scope: 'all' as const }
        : { section: section ?? '', action: action ?? '', scope: cell.scope, ids: [] }
    })

  try {
    await saveGrants.mutateAsync({ id: props.userId, grants })
    toast.success('Доступи збережено')
  } catch {
    // Errors surface via the global toast handler.
  }
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <div
      v-if="props.isAdmin"
      class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Головний адміністратор — має всі доступи.
    </div>

    <p v-if="isLoading" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else class="overflow-x-auto">
      <table class="w-full min-w-160 border-collapse text-sm">
        <thead>
          <tr class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
            <th class="py-2.5 pr-4 font-medium">Розділ</th>
            <th v-for="action in actionColumns" :key="action" class="px-3 py-2.5 text-center font-medium">
              {{ getActionLabel(action) }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="section in sections" :key="section.section" class="border-b border-slate-100">
            <td class="py-3 pr-4 font-medium text-slate-900">{{ getSectionLabel(section.section) }}</td>
            <td v-for="action in actionColumns" :key="action" class="px-3 py-3 text-center align-top">
              <div v-if="section.actions.includes(action)" class="inline-flex flex-col items-center gap-1.5">
                <Checkbox
                  v-if="!props.isAdmin"
                  v-model="cells[cellKey(section.section, action)]!.enabled"
                  :aria-label="`${getSectionLabel(section.section)} — ${getActionLabel(action)}`"
                />
                <Checkbox v-else :model-value="true" :disabled="true" aria-label="Доступ адміністратора" />

                <Select
                  v-if="!props.isAdmin && cells[cellKey(section.section, action)]?.enabled"
                  v-model="cells[cellKey(section.section, action)]!.scope"
                  :options="SCOPE_OPTIONS"
                  size="sm"
                  class="w-28"
                />
              </div>
              <span v-else class="text-slate-300">—</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <p v-if="!props.isAdmin" class="text-xs text-slate-400">
      Області «Магазини» та «Регіони» потребують вибору конкретних записів — цей вибір буде додано окремо.
    </p>

    <div v-if="!props.isAdmin" class="flex justify-end">
      <PrimaryButton :loading="saveGrants.isPending.value" :disabled="isLoading" @click="onSave">
        Зберегти доступи
      </PrimaryButton>
    </div>
  </div>
</template>
