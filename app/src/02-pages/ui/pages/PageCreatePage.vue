<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'
import { useRouter } from 'vue-router'

import { useCreatePageAction } from '@/06-entities/page'

import { useActiveShop } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { BackLink, Form, FormTextField, PageHeader, PrimaryButton, TranslatableInput } from '@/07-shared/ui'

const router = useRouter()

// A custom page is created inside the active shop context (its languages fill the title).
const { activeShopId, activeShop } = useActiveShop()

const languages = computed(() => activeShop.value?.languages ?? [])
const defaultLanguage = computed(() => activeShop.value?.default_language ?? languages.value[0] ?? '')

const createPage = useCreatePageAction()

type CreatePageFormPayload = {
  key: string
  title: Record<string, string | null>
}

const form = useForm<CreatePageFormPayload>(
  {
    key: '',
    title: {}
  },
  {
    key: [required()]
  }
)

// Keep title locales in sync with the shop languages and require each one.
watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.title)) form.payload.title[locale] = null
    }

    const rules: Record<string, Rule[]> = { key: [required()] }
    for (const locale of locales) rules[`title.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const title: Record<string, string> = {}
  for (const locale of languages.value) title[locale] = form.payload.title[locale] ?? ''

  try {
    const response = await createPage.mutateAsync({
      payload: {
        shop_id: activeShopId.value || '',
        key: (form.payload.key ?? '').trim(),
        title
      },
      form
    })
    router.push({ name: RouteNames.PageEdit, params: { id: response.result.id } })
  } catch {
    // Field errors (e.g. duplicate key) are sunk into the form; others toast.
  }
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Pages }">До списку сторінок</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Нова сторінка</h1>
      <p class="mt-1 text-sm text-slate-500">Кастомна контентна сторінка магазину з унікальним ключем.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <Form :form="form" @submit="onSubmit">
        <FormTextField
          v-model="form.payload.key"
          name="key"
          label="Ключ"
          placeholder="about-us"
          class="font-mono"
        />
        <p class="-mt-2 text-xs text-slate-400">Слаг: лише малі літери, цифри, «-» та «_», до 64 символів.</p>

        <TranslatableInput
          v-if="languages.length"
          v-model="form.payload.title"
          name="title"
          label="Назва"
          :languages="languages"
          :default-language="defaultLanguage"
          placeholder="Назва сторінки"
        />
        <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

        <template #footer>
          <div class="flex justify-end">
            <PrimaryButton type="submit" :loading="createPage.isPending.value">Створити сторінку</PrimaryButton>
          </div>
        </template>
      </Form>
    </div>
  </div>
</template>
