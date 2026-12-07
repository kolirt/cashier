import type { PrimitiveProps } from 'reka-ui'
import type { Component, HTMLAttributes } from 'vue'
import type { RouteLocationRaw } from 'vue-router'

interface PublicBaseButtonProps extends PrimitiveProps {
  type?: 'button' | 'submit'
  to?: RouteLocationRaw
  href?: string
  disabled?: boolean
  loading?: boolean
  active?: boolean

  icon?: Component
  iconPosition?: 'left' | 'right'

  disableActiveEffect?: boolean
  autoFocus?: boolean

  class?: HTMLAttributes['class']
}

interface BaseButtonProps extends PublicBaseButtonProps {
  iconSize?: number
  iconClass?: HTMLAttributes['class']
}

export { type BaseButtonProps, type PublicBaseButtonProps }
