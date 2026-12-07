import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateShopAggregatorSettingsPayload, updateShopAggregatorSettings } from '../../api'
import { shopAggregatorSettingsKeys } from '../query/keys'

type UpdateShopAggregatorSettingsVariables = {
  shopId: string
  payload: UpdateShopAggregatorSettingsPayload
  form?: ValidationFormSink
}

function useUpdateShopAggregatorSettingsAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ shopId, payload, form }: UpdateShopAggregatorSettingsVariables) =>
      updateShopAggregatorSettings(shopId, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: shopAggregatorSettingsKeys._def })
    }
  })
}

export { useUpdateShopAggregatorSettingsAction }
