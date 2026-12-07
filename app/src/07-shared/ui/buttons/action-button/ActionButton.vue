<script lang="ts" setup>
import { TooltipArrow, TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui'

import { cn } from '@/07-shared/utils'

import { BaseButton, delegateBaseButtonProps } from '../base-button'
import { type ActionButtonProps, actionButtonIconSize, actionButtonVariants } from './interface'

// The root (TooltipProvider) renders no DOM node, so fallthrough attrs —
// including @click listeners — would silently vanish. Re-bind them onto the
// real button instead.
defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<ActionButtonProps>(), {
  variant: 'normal',
  size: 'sm'
})

const delegatedProps = delegateBaseButtonProps(props)
</script>

<template>
  <TooltipProvider :delay-duration="400">
    <TooltipRoot>
      <TooltipTrigger as-child>
        <BaseButton
          v-bind="{ ...$attrs, ...delegatedProps }"
          :icon-size="actionButtonIconSize[props.size]"
          :class="cn(actionButtonVariants({ variant: props.variant, size: props.size }), props.class)"
        >
          <!-- The slot IS the accessible name; visually the button stays icon-only. -->
          <span class="sr-only"><slot /></span>
        </BaseButton>
      </TooltipTrigger>

      <TooltipPortal>
        <TooltipContent
          :side-offset="6"
          class="z-50 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-md"
        >
          <slot />
          <TooltipArrow class="fill-slate-900" :width="8" :height="4" />
        </TooltipContent>
      </TooltipPortal>
    </TooltipRoot>
  </TooltipProvider>
</template>
