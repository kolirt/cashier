import { ModalClosedError, openModal } from '@kolirt/vue-modal'

import BalanceAdjustModal from '../ui/BalanceAdjustModal.vue'
import type { BalanceAdjustModalProps, BalanceAdjustResult } from '../interface'

// Call sites never call openModal() directly — they open through this composable.
export function useBalanceAdjustModal() {
  function openBalanceAdjust(request: BalanceAdjustModalProps): Promise<BalanceAdjustResult | null> {
    return openModal<BalanceAdjustResult>(BalanceAdjustModal, {
      props: request
    }).catch((error) => {
      if (error instanceof ModalClosedError) return null
      throw error
    })
  }

  return { openBalanceAdjust }
}
