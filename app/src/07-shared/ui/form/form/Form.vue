<script lang="ts" setup>
import { ValidationForm } from '@kolirt/vue-validation-kit'
import { useId } from 'vue'

import { cn } from '@/07-shared/utils'

import type { FormProps } from './interface'

const props = defineProps<FormProps>()

const emit = defineEmits<{ submit: [] }>()

const id = useId()
</script>

<template>
  <ValidationForm :id="id" :form="props.form" :class="cn('flex flex-col gap-4', props.class)" @submit="emit('submit')">
    <slot :id="id" />

    <div v-if="$slots.footer" class="flex flex-col gap-2">
      <slot name="footer" />
    </div>
  </ValidationForm>
</template>
