<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref } from 'vue'

import {
  type AggregatorMapping,
  useCreateAggregatorMappingAction,
  useUpdateAggregatorMappingAction
} from '@/06-entities/aggregator-mapping'

import { useProductVariationsQuery } from '@/06-entities/product-variation'

import { useProductsQuery } from '@/06-entities/product'

import { Form, FormTextField, PrimaryButton, Select, type SelectOption } from '@/07-shared/ui'

import type { MappingFormProps } from '../interface'
import { buildVariationLabel } from '../lib/variationLabel'

const props = withDefaults(defineProps<MappingFormProps>(), {
  mapping: null
})

const emit = defineEmits<{ saved: [mapping: AggregatorMapping]; cancel: [] }>()

const isEdit = computed(() => Boolean(props.mapping))

const TARGET_TYPE_OPTIONS: SelectOption[] = [
  { value: 'variation', label: 'Варіація товару' },
  { value: 'frontpad', label: 'Frontpad-код' }
]

const createMapping = useCreateAggregatorMappingAction()
const updateMapping = useUpdateAggregatorMappingAction()

const productsQuery = useProductsQuery(() => ({ shop_id: props.shopId, perPage: 100 }))
const variationsQuery = useProductVariationsQuery(() => ({ shop_id: props.shopId, perPage: 100 }))

const products = computed(() => productsQuery.data.value?.items ?? [])
const variations = computed(() => variationsQuery.data.value?.items ?? [])

const variationOptions = computed<SelectOption[]>(() =>
  variations.value.map((variation) => ({
    value: variation.id,
    label: buildVariationLabel(variation, products.value)
  }))
)

type MappingFormPayload = {
  external_code: string
  targetType: 'variation' | 'frontpad'
  product_variation_id: string | null
  frontpad_code: string
}

const initialTargetType = ref<'variation' | 'frontpad'>(
  props.mapping?.product_variation_id ? 'variation' : 'frontpad'
)

const form = useForm<MappingFormPayload>(
  {
    external_code: props.mapping?.external_code ?? '',
    targetType: initialTargetType.value,
    product_variation_id: props.mapping?.product_variation_id ?? null,
    frontpad_code: props.mapping?.frontpad_code ?? ''
  },
  {
    external_code: [required()]
  }
)

const isPending = computed(() => createMapping.isPending.value || updateMapping.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  // Mutual exclusivity is enforced here: only the field matching the selected
  // target type is ever sent, the other is always null.
  const isVariationTarget = form.payload.targetType === 'variation'
  const target = isVariationTarget
    ? { product_variation_id: form.payload.product_variation_id, frontpad_code: null }
    : { product_variation_id: null, frontpad_code: (form.payload.frontpad_code ?? '').trim() || null }

  try {
    const response = props.mapping
      ? await updateMapping.mutateAsync({ id: props.mapping.id, payload: target, form })
      : await createMapping.mutateAsync({
          payload: {
            aggregator: 'glovo',
            shop_id: props.shopId,
            external_code: (form.payload.external_code ?? '').trim(),
            ...target
          },
          form
        })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <FormTextField
      v-model="form.payload.external_code"
      name="external_code"
      label="Код Glovo"
      placeholder="Наприклад, GLV-1234"
      class="font-mono"
    />

    <Select
      v-model="form.payload.targetType"
      name="targetType"
      label="Ціль мапінгу"
      :options="TARGET_TYPE_OPTIONS"
    />

    <Select
      v-if="form.payload.targetType === 'variation'"
      v-model="form.payload.product_variation_id"
      name="product_variation_id"
      label="Варіація товару"
      :options="variationOptions"
      placeholder="Оберіть варіацію…"
    />

    <div v-else class="flex flex-col gap-1.5">
      <FormTextField
        v-model="form.payload.frontpad_code"
        name="frontpad_code"
        label="Frontpad-код"
        placeholder="Код товару у Frontpad"
        class="font-mono"
      />
      <p class="text-xs text-slate-400">Використовується, коли товару немає серед варіацій каталогу.</p>
    </div>

    <template #footer>
      <div class="flex justify-end gap-2">
        <PrimaryButton variant="secondary" @click="emit('cancel')">Скасувати</PrimaryButton>
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти мапінг' : 'Додати мапінг' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
