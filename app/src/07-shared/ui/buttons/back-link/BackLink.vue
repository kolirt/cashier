<script lang="ts" setup>
import { ArrowLeftIcon } from 'lucide-vue-next'

import { cn } from '@/07-shared/utils'

import type { BackLinkProps } from './interface'

// Page-header back navigation: a quiet pill that gains a surface on hover and
// nudges the arrow, so it reads as an action, not plain text.
const props = defineProps<BackLinkProps>()
</script>

<template>
  <RouterLink
    :to="props.to"
    :class="
      cn(
        'group -ml-2.5 inline-flex w-fit items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-slate-500 transition-colors hover:bg-slate-200/60 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none active:scale-95',
        props.class
      )
    "
  >
    <ArrowLeftIcon :size="15" class="transition-transform duration-150 group-hover:-translate-x-0.5" />
    <slot />
  </RouterLink>
</template>
