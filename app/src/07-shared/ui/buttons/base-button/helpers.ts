import { reactivePick } from '@vueuse/core'

import type { PublicBaseButtonProps } from './interface'

// Static token → arbitrary-property class mapping (Tailwind must see literal classes).
// Extend a group when a new variant needs a color that is not mapped yet.
const buttonVariableClasses = {
  foregroundColor: {
    'var(--color-white)': '[--foreground-color:var(--color-white)]',
    'var(--color-slate-900)': '[--foreground-color:var(--color-slate-900)]',
    'var(--color-slate-600)': '[--foreground-color:var(--color-slate-600)]',
    'var(--color-slate-500)': '[--foreground-color:var(--color-slate-500)]',
    'var(--color-slate-400)': '[--foreground-color:var(--color-slate-400)]',
    'var(--color-sky-700)': '[--foreground-color:var(--color-sky-700)]',
    'var(--color-indigo-600)': '[--foreground-color:var(--color-indigo-600)]',
    'var(--color-amber-600)': '[--foreground-color:var(--color-amber-600)]',
    'var(--color-emerald-600)': '[--foreground-color:var(--color-emerald-600)]',
    'var(--color-rose-600)': '[--foreground-color:var(--color-rose-600)]'
  },
  foregroundHoverColor: {
    'var(--color-white)': '[--foreground-hover-color:var(--color-white)]',
    'var(--color-slate-900)': '[--foreground-hover-color:var(--color-slate-900)]',
    'var(--color-slate-600)': '[--foreground-hover-color:var(--color-slate-600)]',
    'var(--color-sky-800)': '[--foreground-hover-color:var(--color-sky-800)]',
    'var(--color-indigo-700)': '[--foreground-hover-color:var(--color-indigo-700)]',
    'var(--color-amber-700)': '[--foreground-hover-color:var(--color-amber-700)]',
    'var(--color-emerald-700)': '[--foreground-hover-color:var(--color-emerald-700)]',
    'var(--color-rose-700)': '[--foreground-hover-color:var(--color-rose-700)]'
  },
  foregroundActiveColor: {
    'var(--color-white)': '[--foreground-active-color:var(--color-white)]',
    'var(--color-slate-900)': '[--foreground-active-color:var(--color-slate-900)]',
    'var(--color-sky-800)': '[--foreground-active-color:var(--color-sky-800)]'
  },
  backgroundColor: {
    'var(--color-indigo-600)': '[--background-color:var(--color-indigo-600)]',
    'var(--color-slate-100)': '[--background-color:var(--color-slate-100)]',
    'var(--color-rose-600)': '[--background-color:var(--color-rose-600)]',
    'var(--color-slate-900)': '[--background-color:var(--color-slate-900)]',
    transparent: '[--background-color:transparent]'
  },
  backgroundHoverColor: {
    'var(--color-indigo-500)': '[--background-hover-color:var(--color-indigo-500)]',
    'var(--color-indigo-50)': '[--background-hover-color:var(--color-indigo-50)]',
    'var(--color-slate-200)': '[--background-hover-color:var(--color-slate-200)]',
    'var(--color-rose-500)': '[--background-hover-color:var(--color-rose-500)]',
    'var(--color-rose-50)': '[--background-hover-color:var(--color-rose-50)]',
    'var(--color-amber-50)': '[--background-hover-color:var(--color-amber-50)]',
    'var(--color-emerald-50)': '[--background-hover-color:var(--color-emerald-50)]',
    'var(--color-slate-800)': '[--background-hover-color:var(--color-slate-800)]',
    'var(--color-slate-100)': '[--background-hover-color:var(--color-slate-100)]',
    transparent: '[--background-hover-color:transparent]'
  },
  backgroundActiveColor: {
    'var(--color-indigo-600)': '[--background-active-color:var(--color-indigo-600)]',
    'var(--color-slate-200)': '[--background-active-color:var(--color-slate-200)]',
    transparent: '[--background-active-color:transparent]'
  },
  borderColor: {
    'var(--color-slate-300)': '[--border-color:var(--color-slate-300)]',
    transparent: '[--border-color:transparent]'
  },
  borderHoverColor: {
    'var(--color-slate-300)': '[--border-hover-color:var(--color-slate-300)]',
    transparent: '[--border-hover-color:transparent]'
  },
  borderActiveColor: {
    'var(--color-slate-300)': '[--border-active-color:var(--color-slate-300)]',
    transparent: '[--border-active-color:transparent]'
  }
}

type ButtonVariableKey = keyof typeof buttonVariableClasses
type ButtonVariables = {
  [K in ButtonVariableKey]?: keyof (typeof buttonVariableClasses)[K]
}

function setButtonVariables(variables: ButtonVariables): string {
  const classes: string[] = []

  for (const [key, value] of Object.entries(variables)) {
    if (value && key in buttonVariableClasses) {
      const mapping = buttonVariableClasses[key as ButtonVariableKey]
      const className = mapping[value as keyof typeof mapping]
      if (className) classes.push(className)
    }
  }

  return classes.join(' ')
}

function delegateBaseButtonProps(props: PublicBaseButtonProps) {
  return reactivePick(
    props,
    'as',
    'asChild',
    'type',
    'to',
    'href',
    'disabled',
    'loading',
    'active',
    'icon',
    'iconPosition',
    'disableActiveEffect',
    'autoFocus'
  )
}

export { type ButtonVariables, setButtonVariables, delegateBaseButtonProps }
