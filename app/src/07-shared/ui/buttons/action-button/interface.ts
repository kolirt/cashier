import { type VariantProps, cva } from 'class-variance-authority'
import type { Component } from 'vue'

import { type PublicBaseButtonProps, setButtonVariables } from '../base-button'

// Compact icon-only button for table row actions (edit / toggle / delete).
// Ghost by default; the tint appears on hover so rows stay calm. The default
// slot carries the label: it is visually hidden inside the button (accessible
// name) and shown as a tooltip on hover/focus.
const actionButtonVariants = cva(
  'flex items-center justify-center rounded-lg focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2',
  {
    variants: {
      variant: {
        normal: [
          setButtonVariables({
            foregroundColor: 'var(--color-slate-500)',
            foregroundHoverColor: 'var(--color-slate-900)',
            backgroundColor: 'transparent',
            backgroundHoverColor: 'var(--color-slate-100)'
          })
        ],
        primary: [
          setButtonVariables({
            foregroundColor: 'var(--color-slate-500)',
            foregroundHoverColor: 'var(--color-indigo-700)',
            backgroundColor: 'transparent',
            backgroundHoverColor: 'var(--color-indigo-50)'
          })
        ],
        warning: [
          setButtonVariables({
            foregroundColor: 'var(--color-slate-500)',
            foregroundHoverColor: 'var(--color-amber-700)',
            backgroundColor: 'transparent',
            backgroundHoverColor: 'var(--color-amber-50)'
          })
        ],
        success: [
          setButtonVariables({
            foregroundColor: 'var(--color-slate-500)',
            foregroundHoverColor: 'var(--color-emerald-700)',
            backgroundColor: 'transparent',
            backgroundHoverColor: 'var(--color-emerald-50)'
          })
        ],
        danger: [
          setButtonVariables({
            foregroundColor: 'var(--color-slate-500)',
            foregroundHoverColor: 'var(--color-rose-700)',
            backgroundColor: 'transparent',
            backgroundHoverColor: 'var(--color-rose-50)'
          })
        ]
      },
      size: {
        sm: 'size-8',
        md: 'size-9'
      }
    },
    defaultVariants: {
      variant: 'normal',
      size: 'sm'
    }
  }
)

const actionButtonIconSize: Record<NonNullable<ActionButtonVariants['size']>, number> = {
  sm: 16,
  md: 18
}

type ActionButtonVariants = VariantProps<typeof actionButtonVariants>

interface ActionButtonProps extends PublicBaseButtonProps {
  icon: Component
  variant?: Exclude<ActionButtonVariants['variant'], null | undefined>
  size?: Exclude<ActionButtonVariants['size'], null | undefined>
}

export { actionButtonIconSize, actionButtonVariants, type ActionButtonProps, type ActionButtonVariants }
