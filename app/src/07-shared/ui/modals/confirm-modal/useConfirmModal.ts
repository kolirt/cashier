import { ModalClosedError, openModal } from '@kolirt/vue-modal'

import ConfirmModal from './ConfirmModal.vue'
import type { ConfirmRequest } from './interface'

// Call sites never call openModal() directly — they open through this composable.
export function useConfirmModal() {
  function confirm(request: ConfirmRequest): Promise<boolean> {
    return openModal<boolean>(ConfirmModal, { props: request }).catch((error) => {
      if (error instanceof ModalClosedError) return false
      throw error
    })
  }

  return { confirm }
}
