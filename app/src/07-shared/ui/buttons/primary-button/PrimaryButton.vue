<script lang="ts" setup>
import { cn } from '@/07-shared/utils'

import { BaseButton, BaseButtonLabel, delegateBaseButtonProps } from '../base-button'
import { type PrimaryButtonProps, primaryButtonVariants } from './interface'

const props = withDefaults(defineProps<PrimaryButtonProps>(), {
  variant: 'primary',
  size: 'md',
  block: false,
  rounded: true
})

const delegatedProps = delegateBaseButtonProps(props)
</script>

<template>
  <BaseButton
    v-bind="delegatedProps"
    :icon-size="20"
    :class="
      cn(
        primaryButtonVariants({ variant: props.variant, size: props.size, block: props.block, rounded: props.rounded }),
        props.class
      )
    "
  >
    <BaseButtonLabel v-if="$slots.default">
      <slot />
    </BaseButtonLabel>
  </BaseButton>
</template>
