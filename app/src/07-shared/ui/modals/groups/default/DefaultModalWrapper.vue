<script lang="ts" setup>
import { ModalContent, ModalRoot, useModalContext } from '@kolirt/vue-modal'
import { XIcon } from 'lucide-vue-next'

import { TextButton } from '@/07-shared/ui/buttons'
import { cn } from '@/07-shared/utils'

const props = defineProps<{ class?: string }>()

const { close } = useModalContext()
</script>

<template>
  <ModalRoot class="flex items-center justify-center overflow-hidden p-4">
    <ModalContent
      :class="
        cn(
          'data-[state=open]:animate-in data-[state=closed]:animate-out fade-in zoom-in-95 fade-out zoom-out-95 data-[state=closed]:fill-mode-forwards relative w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-2xl',
          props.class
        )
      "
    >
      <TextButton variant="muted" :icon="XIcon" aria-label="Закрити" class="absolute top-4 right-4" @click="close()" />

      <slot />
    </ModalContent>
  </ModalRoot>
</template>
