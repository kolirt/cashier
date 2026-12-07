<script lang="ts" setup>
import { cn } from '@/07-shared/utils'

import type { PageHeaderProps } from './interface'

// Page heading bar (back link / title / actions) pinned to the top of the
// content scroll area. The negative top margin + matching padding compensate
// <main>'s py-8 so scrolled content never peeks above the bar.
const props = defineProps<PageHeaderProps>()
</script>

<template>
  <div
    :class="
      cn(
        'sticky top-0 z-10 -mt-8 border-b border-slate-200/70 bg-slate-50/95 pt-6 pb-4 backdrop-blur-sm',
        props.class
      )
    "
  >
    <slot />
  </div>
</template>
