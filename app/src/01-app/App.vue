<script lang="ts" setup>
import { useRoute } from 'vue-router'

import { ToastContainer } from '@/07-shared/lib/toast'
import { ConfirmModalTarget, DefaultModalTarget } from '@/07-shared/ui'

const route = useRoute()
</script>

<template>
  <!-- Resolved layout (from the global layout middleware) wraps the routed view. -->
  <component :is="route.meta.layout?.component ?? 'div'">
    <RouterView />
  </component>

  <!-- Modal group targets (mounted once, never behind a v-if). -->
  <DefaultModalTarget />
  <ConfirmModalTarget />

  <ToastContainer />
</template>
