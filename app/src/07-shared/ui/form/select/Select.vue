<script lang="ts" setup>
import { ChevronDownIcon } from 'lucide-vue-next'
import { SelectRoot, SelectTrigger, SelectValue } from 'reka-ui'
import { onMounted, ref, useTemplateRef } from 'vue'

import { autoFocus, cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import SelectContent from './SelectContent.vue'
import { CLEAR_VALUE } from './constants'
import type { SelectProps } from './interface'

const props = withDefaults(defineProps<SelectProps>(), {
  size: 'md'
})

const SIZE_CLASSES: Record<NonNullable<SelectProps['size']>, string> = {
  sm: 'h-8 rounded-md px-2.5 text-xs',
  md: 'h-11 rounded-lg px-3.5 text-sm'
}

const formFieldProps = delegateFormFieldProps(props)
const modelValue = defineModel<string | number | null>()
const open = ref(false)

const triggerRef = useTemplateRef<HTMLElement>('triggerRef')

function onUpdateModelValue(next: unknown) {
  modelValue.value = next === CLEAR_VALUE ? null : (next as string | number | null)
}

onMounted(() => {
  if (props.autoFocus) autoFocus(triggerRef)
})
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, fieldName, firstError, disabled, loading }">
      <SelectRoot
        @update:model-value="onUpdateModelValue"
        v-model:open="open"
        :disabled="disabled || loading"
        :model-value="modelValue"
        :name="fieldName"
      >
        <SelectTrigger
          ref="triggerRef"
          :id="props.id ?? slotId"
          :aria-invalid="Boolean(firstError)"
          :class="
            cn(
              'inline-flex w-full cursor-pointer items-center justify-between gap-2 border bg-white text-left text-slate-900 transition-colors focus:ring-2 focus:outline-none data-[disabled]:cursor-not-allowed data-[disabled]:opacity-60 data-[placeholder]:text-slate-400',
              SIZE_CLASSES[props.size],
              firstError
                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30'
                : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/30'
            )
          "
        >
          <SelectValue :placeholder="props.placeholder ?? 'Оберіть…'" class="truncate" />
          <ChevronDownIcon
            :size="16"
            class="shrink-0 text-slate-400 transition-transform duration-150"
            :class="open ? 'rotate-180' : ''"
          />
        </SelectTrigger>

        <SelectContent :clear-label="props.clearLabel" :clearable="props.clearable" :options="props.options" />
      </SelectRoot>
    </template>
  </FormField>
</template>
