<script lang="ts" setup>
import { reactivePick } from '@vueuse/core'
import { Primitive } from 'reka-ui'
import { computed, onMounted, useTemplateRef } from 'vue'

import { LoaderIcon } from '@/07-shared/ui/icons'
import { autoFocus, cn } from '@/07-shared/utils'

import BaseButtonIcon from './BaseButtonIcon.vue'
import BaseButtonLink from './BaseButtonLink.vue'
import type { BaseButtonProps } from './interface'

const props = withDefaults(defineProps<BaseButtonProps>(), {
  as: 'button',
  type: 'button',
  iconPosition: 'left',
  iconSize: 20
})

const primitiveRef = useTemplateRef('primitiveRef')

const as = computed(() => {
  if (props.to || props.href) return BaseButtonLink
  return props.as
})

const pickedProps = reactivePick(props, 'as', 'asChild', 'to', 'href', 'disabled')

// `type` MUST reach real <button> nodes: inside a form a typeless button
// defaults to `type="submit"` — every icon/action button would submit the
// form. Links (to/href) don't take it.
const delegatedProps = computed(() => ({
  ...pickedProps,
  ...(props.to || props.href ? {} : { type: props.type })
}))

const showSpinnerOverlay = computed(() => props.loading && !props.icon)

onMounted(() => {
  if (props.autoFocus) autoFocus(primitiveRef)
})
</script>

<template>
  <Primitive
    ref="primitiveRef"
    v-bind="delegatedProps"
    :as="as"
    :class="
      cn(
        'btn',
        {
          loading: props.loading,
          'disable-active': props.disableActiveEffect,
          'is-active': props.active,
          'relative text-transparent': showSpinnerOverlay
        },
        props.class
      )
    "
  >
    <BaseButtonIcon
      v-if="props.icon && props.iconPosition === 'left'"
      :icon="props.icon"
      :loading="props.loading"
      :size="props.iconSize"
      :class="props.iconClass"
    />

    <slot />

    <BaseButtonIcon
      v-if="props.icon && props.iconPosition === 'right'"
      :icon="props.icon"
      :loading="props.loading"
      :size="props.iconSize"
      :class="props.iconClass"
    />

    <span v-if="showSpinnerOverlay" class="absolute inset-0 flex items-center justify-center text-(--foreground-color)">
      <LoaderIcon :size="props.iconSize" />
    </span>
  </Primitive>
</template>
