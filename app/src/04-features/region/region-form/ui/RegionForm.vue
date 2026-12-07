<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'

import { type Region, useCreateRegionAction, useUpdateRegionAction } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Form, FormTextField, PrimaryButton, TranslatableInput } from '@/07-shared/ui'

import type { RegionFormProps } from '../interface'

const props = withDefaults(defineProps<RegionFormProps>(), {
  region: null
})

const emit = defineEmits<{ saved: [region: Region] }>()

const isEdit = computed(() => Boolean(props.region))

// The shop comes from the global context on create; on edit it is the record's owner.
const { activeShop, shops } = useActiveShop()
const createRegion = useCreateRegionAction()
const updateRegion = useUpdateRegionAction()

const ownerShop = computed(() => {
  if (props.region) return shops.value.find((shop) => shop.id === props.region!.shop_id) ?? null
  return activeShop.value
})

type RegionFormPayload = {
  sort_order: number
  name: Record<string, string>
}

const form = useForm<RegionFormPayload>(
  {
    sort_order: props.region?.sort_order ?? 0,
    name: { ...(props.region?.name ?? {}) }
  },
  {}
)

// Locales come from the owning shop; before shops load in edit mode,
// fall back to the region's own name keys so the fields render immediately.
const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.region) return Object.keys(props.region.name)
  return []
})

// Keep payload keys + per-locale rules in sync with the shop's languages.
watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = {}
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

const isPending = computed(() => createRegion.isPending.value || updateRegion.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  // Only the shop's locales go to the API (stale keys are pruned).
  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  const sortOrder = Number(form.payload.sort_order ?? 0) || 0

  try {
    const response = props.region
      ? await updateRegion.mutateAsync({
          id: props.region.id,
          payload: { name, sort_order: sortOrder },
          form
        })
      : await createRegion.mutateAsync({
          payload: { shop_id: activeShop.value?.id ?? '', name, sort_order: sortOrder },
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
    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва регіону"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок сортування" type="number" />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити регіон' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
