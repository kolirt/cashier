<script lang="ts" setup>
import { FileTextIcon, UploadIcon } from 'lucide-vue-next'
import { computed, ref } from 'vue'

import type { PageFieldSchema, PageFieldValue, PageFile } from '@/06-entities/page'

import { Checkbox, FormField, FormTextField, FormTextarea, ImageUpload, TranslatableInput } from '@/07-shared/ui'

// Renders a single addition field from its schema. Translatable fields feed off the
// owning shop's languages; file fields upload immediately and store the returned uuid.
const props = defineProps<{
  schema: PageFieldSchema
  // Full validation-kit path, e.g. `additions.0.object_data.heading` (locale suffix added by TranslatableInput).
  name: string
  languages: string[]
  defaultLanguage: string
  // Absolute URL of the currently stored file (image/pdf), resolved from the addition's files[].
  currentFileUrl?: string | null
  // Uploads a picked file and resolves to its stored { uuid, url }.
  upload?: (file: File) => Promise<PageFile>
}>()

const model = defineModel<PageFieldValue>()

// Hint shown for reference-select field types whose pickers are not built yet.
const SELECT_TYPES = new Set(['icon-select', 'category-select', 'product-select', 'hour-select'])
const isSelectPlaceholder = computed(() => SELECT_TYPES.has(props.schema.type))

// ── typed proxies over the loosely-typed field value ──
const translatableModel = computed<Record<string, string | null>>({
  get: () => (model.value as Record<string, string | null> | null) ?? {},
  set: (value) => {
    model.value = value as PageFieldValue
  }
})

const scalarModel = computed<string | number | null>({
  get: () => (model.value as string | number | null | undefined) ?? null,
  set: (value) => {
    model.value = value
  }
})

const textModel = computed<string | null>({
  get: () => {
    const raw = model.value
    return typeof raw === 'string' ? raw : null
  },
  set: (value) => {
    model.value = value
  }
})

const booleanModel = computed<boolean>({
  get: () => model.value === true,
  set: (value) => {
    model.value = value
  }
})

const isNumberCast = computed(() => props.schema.cast === 'int' || props.schema.cast === 'float')

// ── file fields (image / pdf) ──
const fileUrl = ref<string | null>(props.currentFileUrl ?? null)
const imageFile = ref<File | null>(null)
const uploading = ref(false)
const pdfInputRef = ref<HTMLInputElement | null>(null)

async function runUpload(file: File) {
  if (!props.upload) return
  uploading.value = true
  try {
    const uploaded = await props.upload(file)
    model.value = uploaded.uuid
    fileUrl.value = uploaded.url
  } finally {
    uploading.value = false
  }
}

async function onImagePicked(file: File | null) {
  if (!file) return
  await runUpload(file)
  // Reset so ImageUpload falls back to the freshly uploaded currentUrl.
  imageFile.value = null
}

async function onPdfPicked(event: Event) {
  const file = (event.target as HTMLInputElement).files?.[0] ?? null
  if (file) await runUpload(file)
  if (pdfInputRef.value) pdfInputRef.value.value = ''
}
</script>

<template>
  <!-- input -->
  <TranslatableInput
    v-if="schema.type === 'input' && schema.translatable"
    v-model="translatableModel"
    :name="name"
    :label="schema.label"
    :languages="languages"
    :default-language="defaultLanguage"
  />
  <FormTextField
    v-else-if="schema.type === 'input'"
    v-model="scalarModel"
    :name="name"
    :label="schema.label"
    :type="isNumberCast ? 'number' : 'text'"
  />

  <!-- textarea -->
  <TranslatableInput
    v-else-if="schema.type === 'textarea' && schema.translatable"
    v-model="translatableModel"
    :name="name"
    :label="schema.label"
    :languages="languages"
    :default-language="defaultLanguage"
    multiline
  />
  <FormTextarea v-else-if="schema.type === 'textarea'" v-model="textModel" :name="name" :label="schema.label" />

  <!-- boolean -->
  <div v-else-if="schema.type === 'boolean'" class="flex flex-col gap-1.5">
    <Checkbox v-model="booleanModel">{{ schema.label }}</Checkbox>
  </div>

  <!-- image -->
  <ImageUpload
    v-else-if="schema.type === 'image'"
    :model-value="imageFile"
    :name="name"
    :label="schema.label"
    :current-url="fileUrl"
    :loading="uploading"
    @update:model-value="onImagePicked"
  />

  <!-- pdf -->
  <FormField v-else-if="schema.type === 'pdf'" :name="name" :label="schema.label" :loading="uploading">
    <div class="flex items-center gap-3">
      <a
        v-if="fileUrl"
        :href="fileUrl"
        target="_blank"
        rel="noopener"
        class="flex items-center gap-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-700 hover:underline"
      >
        <FileTextIcon :size="15" />
        Поточний PDF
      </a>
      <span v-else class="text-sm text-slate-400">Файл не завантажено</span>

      <label
        class="flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:border-indigo-300 hover:bg-indigo-50/60 hover:text-indigo-700 active:scale-95"
      >
        <UploadIcon :size="15" />
        Завантажити PDF
        <input ref="pdfInputRef" type="file" accept="application/pdf" class="sr-only" @change="onPdfPicked" />
      </label>
    </div>
  </FormField>

  <!-- reference selects (pickers pending) -->
  <div v-else-if="isSelectPlaceholder" class="flex flex-col gap-1.5">
    <FormTextField v-model="scalarModel" :name="name" :label="schema.label" />
    <p class="text-xs text-slate-400">Вибір зі списку буде додано.</p>
  </div>

  <!-- unknown type fallback -->
  <FormTextField v-else v-model="scalarModel" :name="name" :label="schema.label" />
</template>
