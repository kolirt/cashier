import { ModalClosedError, openModal } from '@kolirt/vue-modal'

import type { ProductVariation } from '@/06-entities/product-variation'

import VariationModal from '../ui/VariationModal.vue'

// Call sites never call openModal() directly — they open through this composable.
export function useVariationModal() {
  function openVariation(request: {
    productId: string
    variation?: ProductVariation | null
  }): Promise<ProductVariation | null> {
    return openModal<ProductVariation>(VariationModal, {
      props: { productId: request.productId, variation: request.variation ?? null }
    }).catch((error) => {
      if (error instanceof ModalClosedError) return null
      throw error
    })
  }

  return { openVariation }
}
