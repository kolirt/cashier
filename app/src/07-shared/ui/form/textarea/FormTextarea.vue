<script lang="ts" setup>
import { onMounted, useTemplateRef } from 'vue'

import { autoFocus, cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { TextareaProps } from './interface'

const props = withDefaults(defineProps<TextareaProps>(), {
  rows: 3
})

const formFieldProps = delegateFormFieldProps(props)

const model = defineModel<string | null>()

const textareaRef = useTemplateRef<HTMLTextAreaElement>('textareaRef')

onMounted(() => {
  if (props.autoFocus) autoFocus(textareaRef)
})
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, fieldName, firstError, disabled, loading }">
      <textarea
        ref="textareaRef"
        :id="props.id ?? slotId"
        :name="fieldName"
        v-model="model"
        :rows="props.rows"
        :placeholder="props.placeholder"
        :disabled="disabled || loading"
        :aria-invalid="Boolean(firstError)"
        :class="
          cn(
            'w-full resize-y rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:ring-2 focus:ring-offset-0 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60',
            firstError
              ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30'
              : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/30'
          )
        "
      />
    </template>
  </FormField>
</template>
