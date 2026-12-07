export type ConfirmVariant = 'primary' | 'danger'

export interface ConfirmModalProps {
  title?: string
  message: string
  confirmText?: string
  cancelText?: string
  variant?: ConfirmVariant
}

// Argument shape for `useConfirmModal().confirm(...)`.
export type ConfirmRequest = ConfirmModalProps
