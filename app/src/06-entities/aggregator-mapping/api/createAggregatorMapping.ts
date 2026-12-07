import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Aggregator, AggregatorMapping } from './types'

// Exactly one of product_variation_id / frontpad_code must be sent — never both.
type CreateAggregatorMappingPayload = {
  aggregator: Aggregator
  shop_id: string
  external_code: string
  product_variation_id?: string | null
  frontpad_code?: string | null
}

type CreateAggregatorMappingOptions = {
  form?: ValidationFormSink
}

type CreateAggregatorMappingResponse = {
  ok: true
  result: AggregatorMapping
}

async function createAggregatorMapping(
  payload: CreateAggregatorMappingPayload,
  options: CreateAggregatorMappingOptions = {}
) {
  const { post } = useHttpRequest()
  return post<CreateAggregatorMappingResponse>('/api/crm/aggregator-mappings', payload, {
    asJson: true,
    form: options.form
  })
}

export {
  createAggregatorMapping,
  type CreateAggregatorMappingOptions,
  type CreateAggregatorMappingPayload,
  type CreateAggregatorMappingResponse
}
