import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { AggregatorMapping } from './types'

// Exactly one of product_variation_id / frontpad_code must be sent — never both.
type UpdateAggregatorMappingPayload = {
  product_variation_id?: string | null
  frontpad_code?: string | null
}

type UpdateAggregatorMappingOptions = {
  form?: ValidationFormSink
}

type UpdateAggregatorMappingResponse = {
  ok: true
  result: AggregatorMapping
}

async function updateAggregatorMapping(
  id: string,
  payload: UpdateAggregatorMappingPayload,
  options: UpdateAggregatorMappingOptions = {}
) {
  const { put } = useHttpRequest()
  return put<UpdateAggregatorMappingResponse>(`/api/crm/aggregator-mappings/${id}`, payload, {
    asJson: true,
    form: options.form
  })
}

export {
  updateAggregatorMapping,
  type UpdateAggregatorMappingOptions,
  type UpdateAggregatorMappingPayload,
  type UpdateAggregatorMappingResponse
}
