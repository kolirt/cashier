export interface UserGrantsEditorProps {
  userId: string
  // Admin has every permission implicitly — the matrix is informational and disabled.
  isAdmin?: boolean
}
