<script lang="ts" setup>
import { Time } from '@internationalized/date'
import { TimeFieldInput, TimeFieldRoot } from 'reka-ui'
import { computed } from 'vue'

import { cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { TimeFieldProps } from './interface'

// Time field on reka-ui TimeField (segmented HH:mm input).
// The model carries an `HH:mm` string or null.
const props = defineProps<TimeFieldProps>()

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<string | null>({ default: null })

const parsed = computed<Time | undefined>(() => {
  if (!model.value) return undefined
  const match = /^(\d{1,2}):(\d{2})$/.exec(model.value)
  if (!match) return undefined
  return new Time(Number(match[1]), Number(match[2]))
})

function onUpdate(value: { hour: number; minute: number } | undefined | null) {
  model.value = value ? `${String(value.hour).padStart(2, '0')}:${String(value.minute).padStart(2, '0')}` : null
}
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, firstError, disabled, loading }">
      <TimeFieldRoot
        v-slot="{ segments }"
        :id="props.id ?? slotId"
        :model-value="parsed"
        :disabled="disabled || loading"
        locale="uk"
        :aria-invalid="Boolean(firstError)"
        :class="
          cn(
            'flex h-9 w-fit items-center rounded-lg border bg-white px-2.5 text-sm text-slate-900 transition-colors select-none focus-within:ring-2 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-60',
            firstError
              ? 'border-rose-400 focus-within:border-rose-500 focus-within:ring-rose-500/30'
              : 'border-slate-300 focus-within:border-indigo-500 focus-within:ring-indigo-500/30'
          )
        "
        @update:model-value="onUpdate"
      >
        <template v-for="segment in segments" :key="segment.part">
          <TimeFieldInput
            :part="segment.part"
            :class="
              segment.part === 'literal'
                ? 'text-slate-400'
                : 'rounded px-0.5 tabular-nums focus:bg-indigo-50 focus:text-indigo-700 focus:outline-none data-[placeholder]:text-slate-400'
            "
          >
            {{ segment.value }}
          </TimeFieldInput>
        </template>
      </TimeFieldRoot>
    </template>
  </FormField>
</template>
