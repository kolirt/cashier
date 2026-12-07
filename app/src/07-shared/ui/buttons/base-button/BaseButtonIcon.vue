<script lang="ts" setup>
import { type Component } from 'vue'

import { LoaderIcon } from '@/07-shared/ui/icons'

const props = withDefaults(
  defineProps<{
    icon: Component
    size?: number
    loading?: boolean
  }>(),
  {
    size: 20
  }
)
</script>

<template>
  <component :is="props.loading ? LoaderIcon : props.icon" :size="props.size" />
</template>
