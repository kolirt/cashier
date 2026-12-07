<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { PlusIcon, Trash2Icon } from 'lucide-vue-next'
import { computed } from 'vue'

import {
  type PageDetail,
  type PageFieldSchema,
  type PageFieldStructure,
  type PageFieldValue,
  type UpdatePageAdditionPayload,
  useUpdatePageAction,
  useUploadAdditionFileAction
} from '@/06-entities/page'

import { useActiveShop } from '@/06-entities/shop'

import { ActionButton, Form, PrimaryButton, TranslatableInput } from '@/07-shared/ui'

import type { PageEditorFormProps } from '../interface'
import DynamicField from './DynamicField.vue'

const props = defineProps<PageEditorFormProps>()

const emit = defineEmits<{ saved: [page: PageDetail] }>()

// The page belongs to the active shop context; its languages drive every translatable field.
const { activeShop } = useActiveShop()

const languages = computed(() => activeShop.value?.languages ?? Object.keys(props.page.title))
const defaultLanguage = computed(() => activeShop.value?.default_language ?? languages.value[0] ?? '')

// Structures/metadata stay on the original record; the editable values live in the form payload,
// index-aligned with this list.
const additions = computed(() => props.page.additions)

const updatePage = useUpdatePageAction()
const uploadFile = useUploadAdditionFileAction()

// ── payload shape mirrors the PUT body so validation paths sink 1:1 ──
type EditorAddition = {
  id: string
  object_data: Record<string, PageFieldValue> | null
  array_data: Array<Record<string, PageFieldValue>> | null
}

type EditorPayload = {
  title: Record<string, string | null>
  additions: EditorAddition[]
}

const langsAtInit = languages.value

function normalizeValue(schema: PageFieldSchema, raw: PageFieldValue | undefined, langs: string[]): PageFieldValue {
  if ((schema.type === 'input' || schema.type === 'textarea') && schema.translatable) {
    const obj: Record<string, string | null> =
      raw && typeof raw === 'object' && !Array.isArray(raw) ? { ...(raw as Record<string, string | null>) } : {}
    for (const locale of langs) if (!(locale in obj)) obj[locale] = null
    return obj
  }
  if (schema.type === 'boolean') return raw === true
  return raw ?? null
}

function normalizeStructureData(
  structure: PageFieldStructure,
  data: Record<string, PageFieldValue> | null | undefined,
  langs: string[]
): Record<string, PageFieldValue> {
  const out: Record<string, PageFieldValue> = {}
  for (const [key, schema] of Object.entries(structure)) {
    out[key] = normalizeValue(schema, data?.[key], langs)
  }
  return out
}

function blankItem(structure: PageFieldStructure): Record<string, PageFieldValue> {
  return normalizeStructureData(structure, undefined, languages.value)
}

const form = useForm<EditorPayload>(
  {
    title: { ...props.page.title },
    additions: props.page.additions.map((addition) => ({
      id: addition.id,
      object_data: addition.object_structure
        ? normalizeStructureData(addition.object_structure, addition.object_data, langsAtInit)
        : null,
      array_data: addition.array_structure
        ? (addition.array_data ?? []).map((item) => normalizeStructureData(addition.array_structure!, item, langsAtInit))
        : null
    }))
  },
  {}
)

function addItem(index: number, structure: PageFieldStructure) {
  const entry = form.payload.additions[index]
  if (!entry) return
  if (!entry.array_data) entry.array_data = []
  entry.array_data.push(blankItem(structure))
}

function removeItem(index: number, itemIndex: number) {
  form.payload.additions[index]?.array_data?.splice(itemIndex, 1)
}

function objectValue(index: number, key: string): PageFieldValue {
  return form.payload.additions[index]?.object_data?.[key] ?? null
}

function setObjectValue(index: number, key: string, value: PageFieldValue | undefined) {
  const data = form.payload.additions[index]?.object_data
  if (data) data[key] = value ?? null
}

function arrayItemsOf(index: number): Array<Record<string, PageFieldValue>> {
  return form.payload.additions[index]?.array_data ?? []
}

function arrayValue(index: number, itemIndex: number, key: string): PageFieldValue {
  return form.payload.additions[index]?.array_data?.[itemIndex]?.[key] ?? null
}

function setArrayValue(index: number, itemIndex: number, key: string, value: PageFieldValue | undefined) {
  const item = form.payload.additions[index]?.array_data?.[itemIndex]
  if (item) item[key] = value ?? null
}

// Resolve a field's stored file URL (image/pdf) from the addition's files[] by its uuid value.
function fileUrlFor(additionIndex: number, value: PageFieldValue): string | null {
  if (typeof value !== 'string') return null
  return additions.value[additionIndex]?.files.find((file) => file.uuid === value)?.url ?? null
}

function uploaderFor(additionId: string) {
  return async (file: File) => {
    const response = await uploadFile.mutateAsync({ pageId: props.page.id, additionId, file })
    return response.result
  }
}

const isPending = computed(() => updatePage.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const title: Record<string, string> = {}
  for (const [locale, value] of Object.entries(form.payload.title)) title[locale] = value ?? ''

  const payloadAdditions: UpdatePageAdditionPayload[] = form.payload.additions.map((entry, index) => {
    const source = additions.value[index]
    return {
      id: entry.id ?? '',
      ...(source?.object_structure ? { object_data: entry.object_data } : {}),
      ...(source?.array_structure ? { array_data: entry.array_data } : {})
    }
  })

  try {
    const response = await updatePage.mutateAsync({
      id: props.page.id,
      payload: { title, additions: payloadAdditions },
      form
    })
    emit('saved', response.result)
  } catch {
    // Field errors are sunk into the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.title"
      name="title"
      label="Назва сторінки"
      :languages="languages"
      :default-language="defaultLanguage"
      placeholder="Назва сторінки"
    />

    <section
      v-for="(addition, index) in additions"
      :key="addition.id"
      class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5"
    >
      <div>
        <h3 class="font-display text-base font-semibold text-slate-900">{{ addition.title }}</h3>
        <p v-if="addition.description" class="mt-0.5 text-sm text-slate-500">{{ addition.description }}</p>
      </div>

      <!-- Object block: flat set of fields -->
      <div v-if="addition.object_structure" class="flex flex-col gap-4">
        <DynamicField
          v-for="(fieldSchema, fieldKey) in addition.object_structure"
          :key="fieldKey"
          :model-value="objectValue(index, fieldKey)"
          :schema="fieldSchema"
          :name="`additions.${index}.object_data.${fieldKey}`"
          :languages="languages"
          :default-language="defaultLanguage"
          :current-file-url="fileUrlFor(index, objectValue(index, fieldKey))"
          :upload="uploaderFor(addition.id)"
          @update:model-value="(value) => setObjectValue(index, fieldKey, value)"
        />
      </div>

      <!-- Array block: repeatable items -->
      <div v-else-if="addition.array_structure" class="flex flex-col gap-3">
        <div
          v-for="(item, itemIndex) in arrayItemsOf(index)"
          :key="itemIndex"
          class="relative flex flex-col gap-4 rounded-lg border border-slate-200 bg-white p-4"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium tracking-wide text-slate-400 uppercase">
              {{ addition.array_item_title }} {{ itemIndex + 1 }}
            </span>
            <ActionButton :icon="Trash2Icon" variant="danger" @click="removeItem(index, itemIndex)">
              Видалити
            </ActionButton>
          </div>

          <DynamicField
            v-for="(fieldSchema, fieldKey) in addition.array_structure"
            :key="fieldKey"
            :model-value="arrayValue(index, itemIndex, fieldKey)"
            :schema="fieldSchema"
            :name="`additions.${index}.array_data.${itemIndex}.${fieldKey}`"
            :languages="languages"
            :default-language="defaultLanguage"
            :current-file-url="fileUrlFor(index, arrayValue(index, itemIndex, fieldKey))"
            :upload="uploaderFor(addition.id)"
            @update:model-value="(value) => setArrayValue(index, itemIndex, fieldKey, value)"
          />
        </div>

        <button
          type="button"
          class="flex h-9 w-fit cursor-pointer items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 text-sm font-medium text-slate-500 transition-colors hover:border-indigo-300 hover:bg-indigo-50/60 hover:text-indigo-700 active:scale-95"
          @click="addItem(index, addition.array_structure)"
        >
          <PlusIcon :size="15" />
          Додати {{ addition.array_item_title }}
        </button>
      </div>
    </section>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">Зберегти сторінку</PrimaryButton>
      </div>
    </template>
  </Form>
</template>
