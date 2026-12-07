import type { HTMLAttributes } from 'vue'

export interface CheckboxProps {
  id?: string
  disabled?: boolean
  // For icon-only / externally-labelled checkboxes; when the default slot is
  // present the slot content IS the accessible label.
  ariaLabel?: string
  class?: HTMLAttributes['class']
  labelClass?: HTMLAttributes['class']
}
