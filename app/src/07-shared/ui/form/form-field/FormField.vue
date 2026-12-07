<script lang="ts" setup>
import { ValidationField } from '@kolirt/vue-validation-kit'
import { useId } from 'vue'

import { cn } from '@/07-shared/utils'

import type { FormFieldProps } from './interface'

// Per-field wrapper: binds a control to @kolirt/vue-validation-kit via `name`,
// exposes `id` / `fieldName` / errors through the scoped slot and renders the
// error message consistently. Every control under `form/` renders it as root.
const props = defineProps<FormFieldProps>()

const id = useId()
</script>

<template>
  <ValidationField
    v-if="props.name"
    v-slot="{ fieldName, firstError, errors }"
    :name="props.name"
    :class="cn('relative flex w-full flex-col gap-1.5', props.class)"
  >
    <label v-if="props.label" :for="id" class="text-sm font-medium text-slate-700">{{ props.label }}</label>

    <slot
      :auto-focus="props.autoFocus"
      :disabled="props.disabled"
      :errors="errors"
      :field-name="fieldName"
      :first-error="firstError"
      :id="id"
      :loading="props.loading"
    />

    <p v-if="firstError" class="text-xs text-rose-600">{{ firstError }}</p>
  </ValidationField>

  <!-- Standalone mode (no validation binding) — filters and controls outside a form. -->
  <div v-else :class="cn('relative flex w-full flex-col gap-1.5', props.class)">
    <label v-if="props.label" :for="id" class="text-sm font-medium text-slate-700">{{ props.label }}</label>

    <slot
      :auto-focus="props.autoFocus"
      :disabled="props.disabled"
      :errors="[]"
      :field-name="undefined"
      :first-error="null"
      :id="id"
      :loading="props.loading"
    />
  </div>
</template>
