import type { User } from '@/06-entities/user'

export interface UserFormProps {
  // Existing user → edit mode (password optional); absent → create mode.
  user?: User | null
}
