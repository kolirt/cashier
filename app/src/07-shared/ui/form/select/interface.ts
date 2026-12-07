import type { FormFieldProps } from '../form-field'

interface SelectOption {
  value: string | number | null
  label: string
  disabled?: boolean
}

interface SelectProps extends FormFieldProps {
  id?: string
  options: SelectOption[]
  placeholder?: string
  clearable?: boolean
  clearLabel?: string
  size?: 'sm' | 'md'
}

interface SelectContentProps {
  options: SelectOption[]
  clearable?: boolean
  clearLabel?: string
}

export type { SelectContentProps, SelectOption, SelectProps }
