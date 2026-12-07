import type { InputTypeHTMLAttribute } from 'vue'

import type { FormFieldProps } from '../form-field'

export interface TextFieldProps extends FormFieldProps {
  // Dotted validation-kit field path (e.g. `email`, `city.name`) — required for a text field.
  name: string
  id?: string
  type?: InputTypeHTMLAttribute
  placeholder?: string
  autocomplete?: string
}
