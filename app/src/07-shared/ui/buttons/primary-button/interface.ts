import { type VariantProps, cva } from 'class-variance-authority'

import { type PublicBaseButtonProps, setButtonVariables } from '../base-button'

const primaryButtonVariants = cva(
  'flex items-center justify-center gap-1.5 font-medium focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2',
  {
    variants: {
      variant: {
        primary: [
          setButtonVariables({
            foregroundColor: 'var(--color-white)',
            foregroundHoverColor: 'var(--color-white)',
            backgroundColor: 'var(--color-indigo-600)',
            backgroundHoverColor: 'var(--color-indigo-500)'
          })
        ],
        secondary: [
          setButtonVariables({
            foregroundColor: 'var(--color-slate-900)',
            foregroundHoverColor: 'var(--color-slate-900)',
            backgroundColor: 'var(--color-slate-100)',
            backgroundHoverColor: 'var(--color-slate-200)'
          })
        ],
        danger: [
          setButtonVariables({
            foregroundColor: 'var(--color-white)',
            foregroundHoverColor: 'var(--color-white)',
            backgroundColor: 'var(--color-rose-600)',
            backgroundHoverColor: 'var(--color-rose-500)'
          })
        ],
        dark: [
          setButtonVariables({
            foregroundColor: 'var(--color-white)',
            foregroundHoverColor: 'var(--color-white)',
            backgroundColor: 'var(--color-slate-900)',
            backgroundHoverColor: 'var(--color-slate-800)'
          })
        ]
      },
      size: {
        sm: 'h-9 px-3 text-sm',
        md: 'h-11 px-4 text-sm',
        lg: 'h-12 px-6 text-base'
      },
      block: {
        true: 'w-full',
        false: ''
      },
      rounded: {
        true: 'rounded-lg',
        false: ''
      }
    },
    defaultVariants: {
      variant: 'primary',
      size: 'md',
      block: false,
      rounded: true
    }
  }
)

type PrimaryButtonVariants = VariantProps<typeof primaryButtonVariants>

interface PrimaryButtonProps extends PublicBaseButtonProps {
  variant?: Exclude<PrimaryButtonVariants['variant'], null | undefined>
  size?: Exclude<PrimaryButtonVariants['size'], null | undefined>
  block?: Exclude<PrimaryButtonVariants['block'], null | undefined>
  rounded?: Exclude<PrimaryButtonVariants['rounded'], null | undefined>
}

export { primaryButtonVariants, type PrimaryButtonVariants, type PrimaryButtonProps }
