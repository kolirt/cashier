<script lang="ts" setup>
import { onMounted, useTemplateRef } from 'vue'

import { autoFocus, cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { TextFieldProps } from './interface'

const props = withDefaults(defineProps<TextFieldProps>(), {
  type: 'text'
})

const formFieldProps = delegateFormFieldProps(props)

// The parent binds the reactive value: `<FormTextField v-model="form.payload.email" ... />`.
const model = defineModel<string | number | null>()

const inputRef = useTemplateRef<HTMLInputElement>('inputRef')

onMounted(() => {
  if (props.autoFocus) autoFocus(inputRef)
})
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, fieldName, firstError, disabled, loading }">
      <input
        ref="inputRef"
        :id="props.id ?? slotId"
        :name="fieldName"
        v-model="model"
        :type="props.type"
        :placeholder="props.placeholder"
        :autocomplete="props.autocomplete"
        :disabled="disabled || loading"
        :aria-invalid="Boolean(firstError)"
        :class="
          cn(
            'h-11 w-full rounded-lg border bg-white px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:ring-2 focus:ring-offset-0 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60',
            firstError
              ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30'
              : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/30'
          )
        "
      />
    </template>
  </FormField>
</template>
