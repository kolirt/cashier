import { reactivePick } from '@vueuse/core'

import type { FormFieldProps } from './interface'

export function delegateFormFieldProps(props: FormFieldProps) {
  return reactivePick(props, 'name', 'label', 'disabled', 'loading', 'autoFocus')
}
