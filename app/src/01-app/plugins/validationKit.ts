import { createValidation as createValidationMaster } from '@kolirt/vue-validation-kit'
import { uk } from '@kolirt/vue-validation-kit/localization'

export function createValidation() {
  return createValidationMaster({
    locale: 'uk',
    messages: { uk },
    clearErrorOnInput: true,
    silentRevalidation: true
  })
}
