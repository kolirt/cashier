import type { HTMLAttributes } from 'vue'

export interface TranslatableInputProps {
  // Base validation-kit field path; per-locale fields are validated as `${name}.${locale}`.
  name: string
  label?: string
  // Locales to render inputs for (usually the owning shop's `languages`, in order).
  languages: string[]
  // Marked with a hint; usually the first language.
  defaultLanguage?: string
  placeholder?: string
  disabled?: boolean
  // Render textareas instead of single-line inputs (descriptions etc.).
  multiline?: boolean
  class?: HTMLAttributes['class']
}
