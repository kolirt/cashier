type Aggregator = 'glovo'

type AggregatorMapping = {
  id: string
  aggregator: Aggregator
  shop_id: string
  external_code: string
  // Mutually exclusive with frontpad_code — exactly one of the two is set.
  product_variation_id: string | null
  frontpad_code: string | null
  createdAt: string
}

type ShopAggregatorSettings = {
  delivery_code: string | null
  surcharge_code: string | null
  service_fee_code: string | null
  default_product_code: string | null
}

export type { Aggregator, AggregatorMapping, ShopAggregatorSettings }
