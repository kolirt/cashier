import type { FormFieldProps } from '../form-field'

interface ColorPickerProps extends FormFieldProps {
  // Preset swatches; the model may also hold a custom hex typed manually.
  presets?: string[]
}

export type { ColorPickerProps }
