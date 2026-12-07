import { useForm } from '@kolirt/vue-validation-kit'
import type { HTMLAttributes } from 'vue'

export interface FormProps {
  form: ReturnType<typeof useForm>
  class?: HTMLAttributes['class']
}
