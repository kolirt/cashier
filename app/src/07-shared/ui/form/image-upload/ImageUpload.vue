<script lang="ts" setup>
import { ImageIcon, UploadIcon, XIcon } from 'lucide-vue-next'
import { computed, onUnmounted, ref, useTemplateRef, watch } from 'vue'

import { cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { ImageUploadProps } from './interface'

// Single-image picker: shows the stored image (edit mode) until a new file is
// chosen; the model carries the File to submit (null = keep the stored one).
const props = withDefaults(defineProps<ImageUploadProps>(), {
  currentUrl: null,
  accept: 'image/*'
})

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<File | null>({ default: null })

const inputRef = useTemplateRef<HTMLInputElement>('inputRef')

// Object URL for the freshly picked file's preview.
const draftUrl = ref<string | null>(null)

watch(model, (file) => {
  if (draftUrl.value) URL.revokeObjectURL(draftUrl.value)
  draftUrl.value = file ? URL.createObjectURL(file) : null
})

onUnmounted(() => {
  if (draftUrl.value) URL.revokeObjectURL(draftUrl.value)
})

const previewUrl = computed(() => draftUrl.value ?? props.currentUrl)

function onFileChange(event: Event) {
  const file = (event.target as HTMLInputElement).files?.[0] ?? null
  if (file) model.value = file
}

function clearDraft() {
  model.value = null
  if (inputRef.value) inputRef.value.value = ''
}
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, disabled, loading }">
      <div
        :class="
          cn('flex items-center gap-4', {
            'pointer-events-none opacity-50': disabled || loading
          })
        "
      >
        <!-- Preview -->
        <div
          class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50"
        >
          <img v-if="previewUrl" :src="previewUrl" alt="" class="h-full w-full object-cover" />
          <ImageIcon v-else :size="24" class="text-slate-300" />
        </div>

        <div class="flex flex-col items-start gap-1.5">
          <div class="flex items-center gap-2">
            <label
              :for="props.id ?? slotId"
              class="flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:border-indigo-300 hover:bg-indigo-50/60 hover:text-indigo-700 active:scale-95"
            >
              <UploadIcon :size="15" />
              {{ model ? 'Замінити файл' : props.currentUrl ? 'Замінити фото' : 'Обрати фото' }}
            </label>

            <button
              v-if="model"
              type="button"
              class="flex h-9 cursor-pointer items-center gap-1 rounded-lg px-2.5 text-sm font-medium text-slate-500 transition-colors hover:bg-rose-50 hover:text-rose-700"
              @click="clearDraft"
            >
              <XIcon :size="14" />
              Скасувати
            </button>
          </div>

          <p class="text-xs text-slate-400">
            {{ model ? model.name : 'PNG, JPG або WEBP до 5 МБ.' }}
          </p>
        </div>

        <input
          ref="inputRef"
          :id="props.id ?? slotId"
          type="file"
          class="sr-only"
          :accept="props.accept"
          @change="onFileChange"
        />
      </div>
    </template>
  </FormField>
</template>
