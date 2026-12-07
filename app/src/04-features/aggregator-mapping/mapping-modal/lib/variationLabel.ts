import type { Product } from '@/06-entities/product'
import type { ProductVariation } from '@/06-entities/product-variation'

import { formatMoney } from '@/07-shared/utils'

function productName(products: Product[], productId: string): string {
  const product = products.find((item) => item.id === productId)
  if (!product) return '—'
  return Object.values(product.name)[0] ?? '—'
}

// Variations carry no descriptive name of their own — distinguish siblings by
// weight/quantity, falling back to their position in the product's list.
function variationDescriptor(variation: ProductVariation): string {
  const parts: string[] = []
  if (variation.weight) parts.push(`${variation.weight} г`)
  if (variation.quantity) parts.push(`${variation.quantity} шт`)
  return parts.length > 0 ? parts.join(' · ') : `варіація №${variation.sort_order}`
}

// Human-readable label for a single variation: "{Товар} — {вага/кількість} (₴ціна)".
function buildVariationLabel(variation: ProductVariation, products: Product[]): string {
  return `${productName(products, variation.product_id)} — ${variationDescriptor(variation)} (${formatMoney(variation.price)})`
}

// Lookup of variation id → label, for resolving mapping targets in a table.
function buildVariationLabelMap(variations: ProductVariation[], products: Product[]): Map<string, string> {
  return new Map(variations.map((variation) => [variation.id, buildVariationLabel(variation, products)]))
}

export { buildVariationLabel, buildVariationLabelMap }
