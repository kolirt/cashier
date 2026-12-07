import type { HTMLAttributes } from 'vue'
import type { RouteLocationRaw } from 'vue-router'

interface BackLinkProps {
  to: RouteLocationRaw
  class?: HTMLAttributes['class']
}

export { type BackLinkProps }
