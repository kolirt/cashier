<script lang="ts" setup>
import { ModalOverlay, ModalTarget } from '@kolirt/vue-modal'
</script>

<template>
  <ModalTarget group="confirm" class="z-70">
    <ModalOverlay
      class="bg-slate-950/60 backdrop-blur-sm data-[state=open]:animate-in fade-in data-[state=closed]:animate-out fade-out data-[state=closed]:fill-mode-forwards"
    />
  </ModalTarget>
</template>
