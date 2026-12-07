import type { FormFieldProps } from '../form-field'

interface DatePickerProps extends FormFieldProps {
  id?: string
  placeholder?: string
  // Nullable model: show a clear button when a value is set.
  clearable?: boolean
}

export type { DatePickerProps }
