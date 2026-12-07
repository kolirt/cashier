import type { HTMLAttributes } from 'vue'

interface FormFieldProps {
  // Absent name = standalone mode: the control renders without a ValidationField
  // binding (used for filters and other controls outside a validation form).
  name?: string
  label?: string
  loading?: boolean
  disabled?: boolean
  autoFocus?: boolean
  class?: HTMLAttributes['class']
}

export { type FormFieldProps }
