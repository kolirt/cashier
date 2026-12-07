<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import type { BaseButtonProps } from './interface'

const props = defineProps<Pick<BaseButtonProps, 'to' | 'href'>>()
const route = useRoute()
const router = useRouter()

const isActive = computed(() => {
  if (!props.to) return false

  const resolved = router.resolve(props.to)

  if (resolved.path !== route.path) return false

  const resolvedQuery = resolved.query
  const resolvedKeys = Object.keys(resolvedQuery)

  if (resolvedKeys.length !== Object.keys(route.query).length) return false

  return resolvedKeys.every((key) => resolvedQuery[key] === route.query[key])
})
</script>

<template>
  <RouterLink v-if="props.to" v-slot="{ href: resolvedHref, navigate }" :to="props.to" custom>
    <a @click="navigate" :href="resolvedHref" :class="{ 'is-active': isActive }">
      <slot />
    </a>
  </RouterLink>

  <a v-else :href="props.href" rel="noopener noreferrer" target="_blank">
    <slot />
  </a>
</template>
