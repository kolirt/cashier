<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { useCategoriesQuery } from '@/06-entities/category'

import { useIngredientsQuery } from '@/06-entities/ingredient'

import { useOptionsQuery } from '@/06-entities/option'

import { type Product, useCreateProductAction, useUpdateProductAction } from '@/06-entities/product'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { useTagsQuery } from '@/06-entities/tag'

import {
  Form,
  FormTextField,
  ImageUpload,
  MultiSelect,
  PrimaryButton,
  Select,
  TranslatableInput
} from '@/07-shared/ui'

import type { ProductFormProps } from '../interface'

const props = withDefaults(defineProps<ProductFormProps>(), {
  product: null
})

const emit = defineEmits<{ saved: [product: Product] }>()

const isEdit = computed(() => Boolean(props.product))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed region.
const { activeShop, shops } = useActiveShop()

// All regions load once; options are narrowed to the owner shop client-side
// (the full set is needed on edit to resolve region → shop).
const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createProduct = useCreateProductAction()
const updateProduct = useUpdateProductAction()

type ProductFormPayload = {
  region_id: string | null
  category_id: string | null
  sort_order: number
  name: Record<string, string>
  description: Record<string, string>
}

const form = useForm<ProductFormPayload>(
  {
    region_id: props.product?.region_id ?? null,
    category_id: props.product?.category_id ?? null,
    sort_order: props.product?.sort_order ?? 0,
    name: { ...(props.product?.name ?? {}) },
    description: { ...(props.product?.description ?? {}) }
  },
  {
    region_id: [required()]
  }
)

// Relations and the photo travel outside the validation payload.
const tagIds = ref<string[]>([...(props.product?.tag_ids ?? [])])
const ingredientIds = ref<string[]>([...(props.product?.ingredient_ids ?? [])])
const optionIds = ref<string[]>([...(props.product?.option_ids ?? [])])
const image = ref<File | null>(null)

const ownerShop = computed(() => {
  if (props.product) {
    const region = regions.value.find((item) => item.id === props.product!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)

// Catalog reference data of the selected region (feeds the pickers below).
const regionId = computed(() => form.payload.region_id ?? undefined)

const categoriesQuery = useCategoriesQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))
const tagsQuery = useTagsQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))
const ingredientsQuery = useIngredientsQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))
const optionsQuery = useOptionsQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))

function toOptions(records: Array<{ id: string; name: Record<string, string> }>) {
  return records.map((record) => ({ value: record.id, label: localName(record) }))
}

const categoryOptions = computed(() => toOptions(categoriesQuery.data.value?.items ?? []))
const tagOptions = computed(() => toOptions(tagsQuery.data.value?.items ?? []))
const ingredientOptions = computed(() => toOptions(ingredientsQuery.data.value?.items ?? []))
const optionOptions = computed(() => toOptions(optionsQuery.data.value?.items ?? []))

// Switching the global shop context on create invalidates region-bound choices.
watch(ownerShop, () => {
  if (!isEdit.value) {
    form.payload.region_id = null
  }
})

// Changing the region invalidates the region-bound relations.
watch(
  () => form.payload.region_id,
  () => {
    if (isEdit.value) return
    form.payload.category_id = null
    tagIds.value = []
    ingredientIds.value = []
    optionIds.value = []
  }
)

const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.product) return Object.keys(props.product.name)
  return []
})

watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
      if (!(locale in form.payload.description)) form.payload.description[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = { region_id: [required()] }
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = ownerShop.value ? record.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

function regionName(region: Region): string {
  return localName(region)
}

const isPending = computed(() => createProduct.isPending.value || updateProduct.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  // The description is optional: all-empty locales collapse to null.
  const description: Record<string, string> = {}
  for (const locale of languages.value) {
    const value = (form.payload.description[locale] ?? '').trim()
    if (value !== '') description[locale] = value
  }

  const shared = {
    name,
    description: Object.keys(description).length ? description : null,
    category_id: form.payload.category_id ?? null,
    tag_ids: tagIds.value,
    ingredient_ids: ingredientIds.value,
    option_ids: optionIds.value,
    sort_order: Number(form.payload.sort_order ?? 0) || 0,
    // Only a freshly picked file is sent; null keeps the stored photo.
    ...(image.value ? { image: image.value } : {})
  }

  try {
    const response = props.product
      ? await updateProduct.mutateAsync({ id: props.product.id, payload: shared, form })
      : await createProduct.mutateAsync({
          payload: { region_id: form.payload.region_id ?? '', ...shared },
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
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Select
        v-model="form.payload.region_id"
        name="region_id"
        label="Регіон"
        :options="regionOptions"
        :disabled="isEdit"
        placeholder="Оберіть регіон…"
      />

      <Select
        v-model="form.payload.category_id"
        name="category_id"
        label="Категорія"
        :options="categoryOptions"
        :disabled="!form.payload.region_id"
        clearable
        clear-label="Без категорії"
        :placeholder="form.payload.region_id ? 'Оберіть категорію…' : 'Спочатку оберіть регіон'"
      />
    </div>

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва товару"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.description"
      name="description"
      label="Опис"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Опис товару (необовʼязково)"
      multiline
    />

    <ImageUpload v-model="image" name="image" label="Фото" :current-url="props.product?.image ?? null" />

    <div class="flex flex-col gap-4 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
      <p class="text-sm font-medium text-slate-700">Звʼязки товару</p>

      <MultiSelect
        v-model="tagIds"
        name="tag_ids"
        label="Теги"
        :options="tagOptions"
        :disabled="!form.payload.region_id"
        placeholder="Оберіть теги…"
      />

      <MultiSelect
        v-model="ingredientIds"
        name="ingredient_ids"
        label="Інгредієнти"
        :options="ingredientOptions"
        :disabled="!form.payload.region_id"
        placeholder="Оберіть інгредієнти…"
      />

      <MultiSelect
        v-model="optionIds"
        name="option_ids"
        label="Опції"
        :options="optionOptions"
        :disabled="!form.payload.region_id"
        placeholder="Оберіть опції…"
      />
    </div>

    <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок сортування" type="number" />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити товар' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
