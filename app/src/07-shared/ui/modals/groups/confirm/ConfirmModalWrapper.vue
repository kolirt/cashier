<script lang="ts" setup>
import { ModalContent, ModalRoot } from '@kolirt/vue-modal'

import { cn } from '@/07-shared/utils'

const props = defineProps<{ class?: string }>()
</script>

<template>
  <ModalRoot class="flex items-center justify-center overflow-hidden p-4">
    <ModalContent
      :class="
        cn(
          'data-[state=open]:animate-in data-[state=closed]:animate-out fade-in zoom-in-95 fade-out zoom-out-95 data-[state=closed]:fill-mode-forwards relative w-full max-w-sm rounded-xl border border-slate-200 bg-white shadow-2xl',
          props.class
        )
      "
    >
      <slot />
    </ModalContent>
  </ModalRoot>
</template>
