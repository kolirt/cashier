<script lang="ts" setup>
import { ModalTitle, useModalContext } from '@kolirt/vue-modal'
import { computed } from 'vue'

import type { ProductVariation } from '@/06-entities/product-variation'

import { DefaultModalWrapper } from '@/07-shared/ui/modals/groups/default'

import type { VariationFormProps } from '../interface'
import VariationForm from './VariationForm.vue'

defineOptions({ modalGroup: 'default' })

const props = withDefaults(defineProps<VariationFormProps>(), {
  variation: null
})

const { confirm, close } = useModalContext<ProductVariation>()

const isEdit = computed(() => Boolean(props.variation))
</script>

<template>
  <DefaultModalWrapper class="max-w-2xl">
    <div class="flex flex-col gap-4">
      <ModalTitle as="h2" class="text-lg font-semibold text-slate-900">
        {{ isEdit ? 'Редагування варіації' : 'Нова варіація' }}
      </ModalTitle>

      <VariationForm
        :product-id="props.productId"
        :variation="props.variation"
        @saved="(variation) => confirm(variation)"
        @cancel="close()"
      />
    </div>
  </DefaultModalWrapper>
</template>
