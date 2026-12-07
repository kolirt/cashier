<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'

import { type CatalogOption, useCreateOptionAction, useUpdateOptionAction } from '@/06-entities/option'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Form, FormTextField, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { OptionFormProps } from '../interface'

const props = withDefaults(defineProps<OptionFormProps>(), {
  option: null
})

const emit = defineEmits<{ saved: [option: CatalogOption] }>()

const isEdit = computed(() => Boolean(props.option))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed region.
const { activeShop, shops } = useActiveShop()

// All regions load once; options are narrowed to the owner shop client-side
// (the full set is needed on edit to resolve region → shop).
const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createOption = useCreateOptionAction()
const updateOption = useUpdateOptionAction()

type OptionFormPayload = {
  region_id: string | null
  sort_order: number
  name: Record<string, string>
}

const form = useForm<OptionFormPayload>(
  {
    region_id: props.option?.region_id ?? null,
    sort_order: props.option?.sort_order ?? 0,
    name: { ...(props.option?.name ?? {}) }
  },
  {
    region_id: [required()]
  }
)

const ownerShop = computed(() => {
  if (props.option) {
    const region = regions.value.find((item) => item.id === props.option!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)

// Switching the global shop context on create invalidates the chosen region.
watch(ownerShop, () => {
  if (!isEdit.value) form.payload.region_id = null
})

const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.option) return Object.keys(props.option.name)
  return []
})

watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = { region_id: [required()] }
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

function regionName(region: Region): string {
  const byDefault = ownerShop.value ? region.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

const isPending = computed(() => createOption.isPending.value || updateOption.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  const shared = {
    name,
    sort_order: Number(form.payload.sort_order ?? 0) || 0
  }

  try {
    const response = props.option
      ? await updateOption.mutateAsync({ id: props.option.id, payload: shared, form })
      : await createOption.mutateAsync({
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
    <Select
      v-model="form.payload.region_id"
      name="region_id"
      label="Регіон"
      :options="regionOptions"
      :disabled="isEdit"
      placeholder="Оберіть регіон…"
    />

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва опції"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва опції"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок сортування" type="number" />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити опцію' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
