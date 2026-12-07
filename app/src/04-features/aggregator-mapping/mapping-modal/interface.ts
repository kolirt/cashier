import type { AggregatorMapping } from '@/06-entities/aggregator-mapping'

export interface MappingFormProps {
  shopId: string
  mapping?: AggregatorMapping | null
}
