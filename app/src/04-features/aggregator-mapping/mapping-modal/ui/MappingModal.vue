<script lang="ts" setup>
import { ModalTitle, useModalContext } from '@kolirt/vue-modal'
import { computed } from 'vue'

import type { AggregatorMapping } from '@/06-entities/aggregator-mapping'

import { DefaultModalWrapper } from '@/07-shared/ui/modals/groups/default'

import type { MappingFormProps } from '../interface'
import MappingForm from './MappingForm.vue'

defineOptions({ modalGroup: 'default' })

const props = withDefaults(defineProps<MappingFormProps>(), {
  mapping: null
})

const { confirm, close } = useModalContext<AggregatorMapping>()

const isEdit = computed(() => Boolean(props.mapping))
</script>

<template>
  <DefaultModalWrapper class="max-w-lg">
    <div class="flex flex-col gap-4">
      <ModalTitle as="h2" class="text-lg font-semibold text-slate-900">
        {{ isEdit ? 'Редагування мапінгу' : 'Новий мапінг' }}
      </ModalTitle>

      <MappingForm
        :shop-id="props.shopId"
        :mapping="props.mapping"
        @saved="(mapping) => confirm(mapping)"
        @cancel="close()"
      />
    </div>
  </DefaultModalWrapper>
</template>
