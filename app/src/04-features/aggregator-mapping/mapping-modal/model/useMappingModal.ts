import { ModalClosedError, openModal } from '@kolirt/vue-modal'

import type { AggregatorMapping } from '@/06-entities/aggregator-mapping'

import MappingModal from '../ui/MappingModal.vue'

// Call sites never call openModal() directly — they open through this composable.
export function useMappingModal() {
  function openMapping(request: {
    shopId: string
    mapping?: AggregatorMapping | null
  }): Promise<AggregatorMapping | null> {
    return openModal<AggregatorMapping>(MappingModal, {
      props: { shopId: request.shopId, mapping: request.mapping ?? null }
    }).catch((error) => {
      if (error instanceof ModalClosedError) return null
      throw error
    })
  }

  return { openMapping }
}
