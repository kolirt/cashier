import { toast } from 'vue-sonner'

// Thin wrapper so call sites never import vue-sonner directly.
export function useToast() {
  return {
    success: (message: string) => toast.success(message),
    error: (message: string) => toast.error(message),
    info: (message: string) => toast(message)
  }
}
