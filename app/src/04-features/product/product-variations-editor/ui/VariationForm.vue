<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref } from 'vue'

import {
  type ProductVariation,
  useCreateProductVariationAction,
  useUpdateProductVariationAction
} from '@/06-entities/product-variation'

import { Form, FormTextField, KeyValueEditor, PrimaryButton } from '@/07-shared/ui'
import { fromCents, toCents } from '@/07-shared/utils'

import type { VariationFormProps } from '../interface'

const props = withDefaults(defineProps<VariationFormProps>(), {
  variation: null
})

const emit = defineEmits<{ saved: [variation: ProductVariation]; cancel: [] }>()

const isEdit = computed(() => Boolean(props.variation))

const createVariation = useCreateProductVariationAction()
const updateVariation = useUpdateProductVariationAction()

type VariationFormPayload = {
  // Edited in hryvnias; converted to kopecks on submit.
  price: number | string
  frontpad_id: number | string | null
  weight: number | string | null
  quantity: number | string | null
  sort_order: number
}

const form = useForm<VariationFormPayload>(
  {
    price: props.variation ? fromCents(props.variation.price) : null,
    frontpad_id: props.variation?.frontpad_id ?? null,
    weight: props.variation?.weight ?? null,
    quantity: props.variation?.quantity ?? null,
    sort_order: props.variation?.sort_order ?? 0
  },
  {
    price: [required()]
  }
)

const externalCodes = ref<Record<string, string> | null>(
  props.variation?.external_codes ? { ...props.variation.external_codes } : null
)

// '' / null → null, otherwise a finite number.
function numOrNull(value: number | string | null): number | null {
  if (value === null || value === '' || value === undefined) return null
  const num = Number(value)
  return Number.isFinite(num) ? num : null
}

const isPending = computed(() => createVariation.isPending.value || updateVariation.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const shared = {
    price: toCents(form.payload.price),
    frontpad_id: numOrNull(form.payload.frontpad_id),
    external_codes: externalCodes.value,
    weight: numOrNull(form.payload.weight),
    quantity: numOrNull(form.payload.quantity),
    sort_order: Number(form.payload.sort_order ?? 0) || 0
  }

  try {
    const response = props.variation
      ? await updateVariation.mutateAsync({ id: props.variation.id, payload: shared, form })
      : await createVariation.mutateAsync({ payload: { product_id: props.productId, ...shared }, form })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <FormTextField v-model="form.payload.price" name="price" label="Ціна, ₴" type="number" placeholder="0" />
      <FormTextField
        v-model="form.payload.frontpad_id"
        name="frontpad_id"
        label="Frontpad ID"
        type="number"
        placeholder="—"
      />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
      <FormTextField v-model="form.payload.weight" name="weight" label="Вага, г" type="number" placeholder="—" />
      <FormTextField
        v-model="form.payload.quantity"
        name="quantity"
        label="Кількість, шт"
        type="number"
        placeholder="—"
      />
      <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок" type="number" />
    </div>

    <KeyValueEditor
      v-model="externalCodes"
      name="external_codes"
      label="Коди агрегаторів"
      key-placeholder="агрегатор (glovo)"
      value-placeholder="код"
      add-label="Додати код"
    />

    <template #footer>
      <div class="flex justify-end gap-2">
        <PrimaryButton variant="secondary" @click="emit('cancel')">Скасувати</PrimaryButton>
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти варіацію' : 'Додати варіацію' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
