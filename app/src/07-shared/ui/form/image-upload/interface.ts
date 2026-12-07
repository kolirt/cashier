import type { FormFieldProps } from '../form-field'

interface ImageUploadProps extends FormFieldProps {
  id?: string
  // Existing image URL (edit mode); shown until a new file is chosen.
  currentUrl?: string | null
  accept?: string
}

export type { ImageUploadProps }
