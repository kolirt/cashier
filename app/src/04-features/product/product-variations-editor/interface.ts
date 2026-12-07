import type { ProductVariation } from '@/06-entities/product-variation'

export interface ProductVariationsEditorProps {
  productId: string
}

export interface VariationFormProps {
  productId: string
  variation?: ProductVariation | null
}
