<script lang="ts" setup>
import { PlusIcon, Trash2Icon } from 'lucide-vue-next'
import { ref, watch } from 'vue'

import { cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { KeyValueEditorProps } from './interface'

// Editable string→string map (e.g. aggregator external codes). Internally rows
// keep a stable identity for v-for; the model gets only rows with a key.
const props = withDefaults(defineProps<KeyValueEditorProps>(), {
  keyPlaceholder: 'ключ',
  valuePlaceholder: 'значення',
  addLabel: 'Додати'
})

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<Record<string, string> | null>({ default: null })

type Row = { id: number; key: string; value: string }

let nextId = 1
const rows = ref<Row[]>(Object.entries(model.value ?? {}).map(([key, value]) => ({ id: nextId++, key, value })))

// Guards the model watcher against updates we emitted ourselves.
let internalUpdate = false

function syncModel() {
  const entries = rows.value.filter((row) => row.key.trim() !== '').map((row) => [row.key.trim(), row.value] as const)

  internalUpdate = true
  model.value = entries.length ? Object.fromEntries(entries) : null
  queueMicrotask(() => {
    internalUpdate = false
  })
}

function addRow() {
  rows.value.push({ id: nextId++, key: '', value: '' })
}

function removeRow(id: number) {
  rows.value = rows.value.filter((row) => row.id !== id)
  syncModel()
}

// External model changes → rebuild rows.
watch(model, (value) => {
  if (internalUpdate) return
  rows.value = Object.entries(value ?? {}).map(([key, val]) => ({ id: nextId++, key, value: val }))
})

const inputClass =
  'h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none'
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ disabled, loading }">
      <div
        :class="
          cn('flex flex-col gap-2', {
            'pointer-events-none opacity-50': disabled || loading
          })
        "
      >
        <div v-for="row in rows" :key="row.id" class="flex items-center gap-2">
          <input
            v-model="row.key"
            type="text"
            :placeholder="props.keyPlaceholder"
            :aria-label="props.keyPlaceholder"
            :class="cn(inputClass, 'max-w-44')"
            @input="syncModel"
          />
          <input
            v-model="row.value"
            type="text"
            :placeholder="props.valuePlaceholder"
            :aria-label="props.valuePlaceholder"
            :class="inputClass"
            @input="syncModel"
          />
          <button
            type="button"
            aria-label="Видалити рядок"
            class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
            @click="removeRow(row.id)"
          >
            <Trash2Icon :size="15" />
          </button>
        </div>

        <button
          type="button"
          class="flex h-9 w-fit cursor-pointer items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 text-sm font-medium text-slate-500 transition-colors hover:border-indigo-300 hover:bg-indigo-50/60 hover:text-indigo-700 active:scale-95"
          @click="addRow"
        >
          <PlusIcon :size="15" />
          {{ props.addLabel }}
        </button>
      </div>
    </template>
  </FormField>
</template>
