<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { type Discount, useCreateDiscountAction, useUpdateDiscountAction } from '@/06-entities/discount'

import { useProductsQuery } from '@/06-entities/product'

import { useProductVariationsQuery } from '@/06-entities/product-variation'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { DatePicker, Form, FormTextField, PrimaryButton, Select } from '@/07-shared/ui'
import { formatMoney, fromCents, toCents } from '@/07-shared/utils'

import type { DiscountFormProps } from '../interface'

const props = withDefaults(defineProps<DiscountFormProps>(), {
  discount: null
})

const emit = defineEmits<{ saved: [discount: Discount] }>()

const isEdit = computed(() => Boolean(props.discount))

const { activeShop, shops } = useActiveShop()

const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createDiscount = useCreateDiscountAction()
const updateDiscount = useUpdateDiscountAction()

type DiscountFormPayload = {
  region_id: string | null
  // UI-only helper for the cascade — never sent to the backend.
  product_id: string | null
  product_variation_id: string | null
  price: number | string
  quantity: number | string | null
}

const form = useForm<DiscountFormPayload>(
  {
    region_id: props.discount?.region_id ?? null,
    product_id: null,
    product_variation_id: props.discount?.product_variation_id ?? null,
    price: props.discount ? fromCents(props.discount.price) : '',
    quantity: props.discount?.quantity ?? null
  },
  {
    region_id: [required()],
    product_variation_id: [required()],
    price: [required()]
  }
)

// Date inputs use YYYY-MM-DD; the API tolerates the date-only form.
const startAt = ref<string | null>(props.discount?.start_at ? props.discount.start_at.slice(0, 10) : null)
const endAt = ref<string | null>(props.discount?.end_at ? props.discount.end_at.slice(0, 10) : null)

const ownerShop = computed(() => {
  if (props.discount) {
    const region = regions.value.find((item) => item.id === props.discount!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: localName(region) }))
)

const regionId = computed(() => form.payload.region_id ?? undefined)

// Products of the selected region feed the first cascade step.
const productsQuery = useProductsQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))
const products = computed(() => productsQuery.data.value?.items ?? [])
const productOptions = computed(() => products.value.map((product) => ({ value: product.id, label: localName(product) })))

// Variations of the chosen product (create) or of the region (edit resolution).
const variationsParams = computed(() =>
  isEdit.value
    ? { page: 1, perPage: 100, region_id: regionId.value }
    : { page: 1, perPage: 100, product_id: form.payload.product_id ?? undefined }
)
const variationsQuery = useProductVariationsQuery(variationsParams)
const variations = computed(() => variationsQuery.data.value?.items ?? [])

const variationOptions = computed(() =>
  variations.value.map((variation) => ({
    value: variation.id,
    label: variation.frontpad_id
      ? `${formatMoney(variation.price)} · #${variation.frontpad_id}`
      : formatMoney(variation.price)
  }))
)

// On edit, resolve the fixed variation → its product for the read-only summary.
const selectedVariation = computed(() =>
  variations.value.find((variation) => variation.id === form.payload.product_variation_id)
)
const selectedProduct = computed(() => {
  const productId = selectedVariation.value?.product_id ?? form.payload.product_id
  return products.value.find((product) => product.id === productId) ?? null
})

// Changing the region invalidates the cascade selections (create only).
watch(
  () => form.payload.region_id,
  () => {
    if (isEdit.value) return
    form.payload.product_id = null
    form.payload.product_variation_id = null
  }
)

// Changing the product invalidates the chosen variation (create only).
watch(
  () => form.payload.product_id,
  () => {
    if (isEdit.value) return
    form.payload.product_variation_id = null
  }
)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = ownerShop.value ? record.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const isPending = computed(() => createDiscount.isPending.value || updateDiscount.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const quantityValue = form.payload.quantity
  const shared = {
    price: toCents(form.payload.price),
    start_at: startAt.value || null,
    end_at: endAt.value || null,
    quantity: quantityValue === null || quantityValue === '' ? null : Number(quantityValue)
  }

  try {
    const response = props.discount
      ? await updateDiscount.mutateAsync({ id: props.discount.id, payload: shared, form })
      : await createDiscount.mutateAsync({
          payload: {
            region_id: form.payload.region_id ?? '',
            product_variation_id: form.payload.product_variation_id ?? '',
            ...shared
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
    <template v-if="!isEdit">
      <Select
        v-model="form.payload.region_id"
        name="region_id"
        label="Регіон"
        :options="regionOptions"
        placeholder="Оберіть регіон…"
      />

      <Select
        v-model="form.payload.product_id"
        label="Товар"
        :options="productOptions"
        :disabled="!form.payload.region_id"
        :placeholder="form.payload.region_id ? 'Оберіть товар…' : 'Спочатку оберіть регіон'"
      />

      <Select
        v-model="form.payload.product_variation_id"
        name="product_variation_id"
        label="Варіація"
        :options="variationOptions"
        :disabled="!form.payload.product_id"
        :placeholder="form.payload.product_id ? 'Оберіть варіацію…' : 'Спочатку оберіть товар'"
      />
    </template>

    <div v-else class="flex flex-col gap-1.5 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
      <p class="text-sm font-medium text-slate-700">Товар / варіація</p>
      <p class="text-sm text-slate-600">
        {{ selectedProduct ? localName(selectedProduct) : '—' }}
        <span v-if="selectedVariation" class="text-slate-500">· {{ formatMoney(selectedVariation.price) }}</span>
      </p>
      <p class="text-xs text-slate-400">Товар і варіацію не можна змінити після створення.</p>
    </div>

    <FormTextField
      v-model="form.payload.price"
      name="price"
      label="Акційна ціна, ₴"
      type="number"
      min="0"
      step="0.01"
      placeholder="0,00"
    />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <DatePicker v-model="startAt" name="start_at" label="Початок" />

      <DatePicker v-model="endAt" name="end_at" label="Завершення" />
    </div>
    <p class="-mt-2 text-xs text-slate-400">Залиште дати порожніми для безстрокової акції.</p>

    <div class="flex flex-col gap-1.5">
      <FormTextField v-model="form.payload.quantity" name="quantity" label="Ліміт одиниць" type="number" min="0" placeholder="Без ліміту" />
      <p class="text-xs text-slate-400">Максимальна кількість одиниць за акційною ціною. Порожньо — без обмеження.</p>
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити акційну ціну' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
