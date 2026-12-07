import type { FormFieldProps } from '../form-field'

export interface TextareaProps extends FormFieldProps {
  // Dotted validation-kit field path — required for a textarea field.
  name: string
  id?: string
  placeholder?: string
  rows?: number
}
