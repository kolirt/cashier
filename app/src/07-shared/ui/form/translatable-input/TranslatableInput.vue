<script lang="ts" setup>
import { cn } from '@/07-shared/utils'

import { FormTextField } from '../text-field'
import { FormTextarea } from '../textarea'
import type { TranslatableInputProps } from './interface'

const props = defineProps<TranslatableInputProps>()

// locale → value. Bind the form payload object directly: per-locale edits mutate it.
const model = defineModel<Record<string, string | null>>({ default: () => ({}) })
</script>

<template>
  <div :class="cn('flex flex-col gap-3', props.class)">
    <component
      :is="props.multiline ? FormTextarea : FormTextField"
      v-for="locale in props.languages"
      :key="locale"
      v-model="model[locale]"
      :name="`${props.name}.${locale}`"
      :label="`${props.label ?? ''} (${locale.toUpperCase()})${locale === props.defaultLanguage ? ' — дефолтна' : ''}`.trim()"
      :placeholder="props.placeholder"
      :disabled="props.disabled"
    />
  </div>
</template>
