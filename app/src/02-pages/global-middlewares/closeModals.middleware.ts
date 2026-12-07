import { closeAllModals, isOpened } from '@kolirt/vue-modal'

import type { Middleware } from '../types'

// Close any open modal on navigation.
const middleware: Middleware = async () => {
  if (isOpened.value) await closeAllModals({ ignoreGuard: true, instantExit: true })
}

export { middleware }
