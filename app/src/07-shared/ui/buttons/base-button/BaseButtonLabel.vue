<script lang="ts" setup>
import type { HTMLAttributes } from 'vue'

import { cn } from '@/07-shared/utils'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()
</script>

<template>
  <span :class="cn('block min-w-0 overflow-hidden text-ellipsis whitespace-nowrap', props.class)">
    <slot />
  </span>
</template>
