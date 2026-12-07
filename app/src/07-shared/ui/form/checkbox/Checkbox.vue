<script lang="ts" setup>
import { CheckIcon } from 'lucide-vue-next'
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui'
import { useId } from 'vue'

import { cn } from '@/07-shared/utils'

import type { CheckboxProps } from './interface'

// Checkbox is used inside checkbox GROUPS (languages, auth methods, grants) where
// the error renders once per group at the form level — so unlike single-value
// controls it is a plain label wrapper, not a FormField descendant. The whole
// label (box + text) toggles the value.
const props = withDefaults(defineProps<CheckboxProps>(), {
  disabled: false
})

const model = defineModel<boolean>({ default: false })

const id = useId()
</script>

<template>
  <label
    :for="props.id ?? id"
    :class="
      cn(
        'flex items-center gap-2.5 select-none',
        props.disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
        props.class
      )
    "
  >
    <CheckboxRoot
      :id="props.id ?? id"
      :model-value="model"
      :disabled="props.disabled"
      :aria-label="props.ariaLabel"
      :class="
        cn(
          'flex size-5 shrink-0 cursor-pointer items-center justify-center rounded border border-slate-300 bg-white transition-colors',
          'focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none',
          'data-[state=checked]:border-indigo-600 data-[state=checked]:bg-indigo-600',
          'disabled:cursor-not-allowed'
        )
      "
      @update:model-value="(value) => (model = value === true)"
    >
      <CheckboxIndicator class="text-white">
        <CheckIcon :size="14" stroke-width="3" />
      </CheckboxIndicator>
    </CheckboxRoot>

    <span v-if="$slots.default" :class="cn('text-sm text-slate-900', props.labelClass)">
      <slot />
    </span>
  </label>
</template>
