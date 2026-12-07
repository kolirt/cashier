<script lang="ts" setup>
import { CheckIcon } from 'lucide-vue-next'
import { SelectContent, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectViewport } from 'reka-ui'
import { computed } from 'vue'

import { CLEAR_VALUE } from './constants'
import type { SelectContentProps, SelectOption } from './interface'

const props = defineProps<SelectContentProps>()

const allOptions = computed<SelectOption[]>(() =>
  props.clearable ? [{ value: CLEAR_VALUE, label: props.clearLabel ?? 'Не обрано' }, ...props.options] : props.options
)
</script>

<template>
  <SelectPortal>
    <SelectContent
      :side-offset="6"
      body-lock
      position="popper"
      position-strategy="fixed"
      class="z-50 max-h-[min(20rem,var(--reka-popper-available-height))] min-w-(--reka-select-trigger-width) overflow-hidden rounded-lg border border-slate-200 bg-white p-1 shadow-lg shadow-slate-900/5"
    >
      <SelectViewport class="flex flex-col gap-0.5">
        <SelectItem
          v-for="option in allOptions"
          :disabled="option.disabled"
          :value="option.value ?? CLEAR_VALUE"
          class="relative flex cursor-pointer items-center rounded-md py-2 pr-9 pl-3 text-sm text-slate-700 outline-none select-none data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50 data-[highlighted]:bg-indigo-50 data-[highlighted]:text-indigo-700 data-[state=checked]:font-medium data-[state=checked]:text-indigo-700"
          :key="String(option.value)"
        >
          <SelectItemText class="truncate">{{ option.label }}</SelectItemText>
          <SelectItemIndicator class="absolute right-2.5 flex size-4 items-center justify-center">
            <CheckIcon :size="16" stroke-width="2.5" />
          </SelectItemIndicator>
        </SelectItem>
      </SelectViewport>
    </SelectContent>
  </SelectPortal>
</template>
