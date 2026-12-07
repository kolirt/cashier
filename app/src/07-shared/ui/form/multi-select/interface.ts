import type { FormFieldProps } from '../form-field'
import type { SelectOption } from '../select'

interface MultiSelectProps extends FormFieldProps {
  id?: string
  options: SelectOption[]
  placeholder?: string
  searchPlaceholder?: string
  emptyLabel?: string
}

export type { MultiSelectProps }
