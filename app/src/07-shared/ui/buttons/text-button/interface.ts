import { type VariantProps, cva } from 'class-variance-authority'

import { type PublicBaseButtonProps, setButtonVariables } from '../base-button'

const textButtonVariants = cva('flex items-center justify-start gap-1.25 text-sm', {
  variants: {
    variant: {
      normal: [
        setButtonVariables({
          foregroundColor: 'var(--color-slate-600)',
          foregroundActiveColor: 'var(--color-slate-900)',
          foregroundHoverColor: 'var(--color-slate-900)'
        })
      ],
      primary: [
        setButtonVariables({
          foregroundColor: 'var(--color-sky-700)',
          foregroundActiveColor: 'var(--color-sky-800)',
          foregroundHoverColor: 'var(--color-sky-800)'
        })
      ],
      muted: [
        setButtonVariables({
          foregroundColor: 'var(--color-slate-400)',
          foregroundActiveColor: 'var(--color-slate-900)',
          foregroundHoverColor: 'var(--color-slate-600)'
        })
      ],
      danger: [
        setButtonVariables({
          foregroundColor: 'var(--color-rose-600)',
          foregroundHoverColor: 'var(--color-rose-700)'
        })
      ]
    },
    size: {
      sm: 'h-5',
      md: 'h-7.5',
      lg: 'h-10'
    }
  },
  defaultVariants: {
    variant: 'normal',
    size: 'md'
  }
})

type TextButtonVariants = VariantProps<typeof textButtonVariants>
type TextButtonSize = Exclude<TextButtonVariants['size'], null | undefined>

const textButtonIconSize: Record<TextButtonSize, number> = { sm: 16, md: 18, lg: 20 }

interface TextButtonProps extends PublicBaseButtonProps {
  variant?: Exclude<TextButtonVariants['variant'], null | undefined>
  size?: TextButtonSize
}

export { textButtonVariants, textButtonIconSize, type TextButtonVariants, type TextButtonProps }
