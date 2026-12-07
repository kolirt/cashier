<script lang="ts" setup>
import { cn } from '@/07-shared/utils'

import { BaseButton, BaseButtonLabel, delegateBaseButtonProps } from '../base-button'
import { type TextButtonProps, textButtonIconSize, textButtonVariants } from './interface'

const props = withDefaults(defineProps<TextButtonProps>(), {
  variant: 'normal',
  size: 'md'
})

const delegatedProps = delegateBaseButtonProps(props)
</script>

<template>
  <BaseButton
    v-bind="delegatedProps"
    :icon-size="textButtonIconSize[props.size]"
    :class="cn(textButtonVariants({ variant: props.variant, size: props.size }), props.class)"
  >
    <BaseButtonLabel v-if="$slots.default">
      <slot />
    </BaseButtonLabel>
  </BaseButton>
</template>
