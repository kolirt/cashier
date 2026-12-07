<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { email, required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import {
  type Shop,
  type ShopAuthMethod,
  type ShopSmtpEncryption,
  type ShopType,
  useCreateShopAction,
  useUpdateShopAction
} from '@/06-entities/shop'

import { ArrowDownIcon, ArrowUpIcon } from 'lucide-vue-next'

import { ActionButton, Checkbox, Form, FormTextField, PrimaryButton, Select, type SelectOption } from '@/07-shared/ui'

import type { ShopFormProps } from '../interface'

const props = withDefaults(defineProps<ShopFormProps>(), {
  shop: null
})

const emit = defineEmits<{ saved: [shop: Shop] }>()

const isEdit = computed(() => Boolean(props.shop))

const createShop = useCreateShopAction()
const updateShop = useUpdateShopAction()

// Мінімальний набір локалей; розширюється за потреби.
const AVAILABLE_LANGUAGES = ['uk', 'ru', 'en']

const AUTH_METHOD_OPTIONS: Array<{ value: ShopAuthMethod; label: string }> = [
  { value: 'phone_otp', label: 'Телефон + OTP' },
  { value: 'email_password', label: 'Email + пароль' },
  { value: 'google', label: 'Google' }
]

const TYPE_OPTIONS: SelectOption[] = [
  { value: 'web', label: 'Web' },
  { value: 'glovo', label: 'Glovo' }
]

const ENCRYPTION_OPTIONS: SelectOption[] = [
  { value: 'tls', label: 'TLS' },
  { value: 'ssl', label: 'SSL' },
  { value: '', label: 'Без шифрування' }
]

type ShopFormPayload = {
  name: string
  type: ShopType
  domain: string
  // SMTP (пошта магазину) — недоступно для Glovo-магазинів.
  smtp_host: string
  smtp_port: number | string
  smtp_username: string
  // Порожньо на редагуванні = пароль не змінюється.
  smtp_password: string
  smtp_encryption: string
  smtp_from_address: string
  smtp_from_name: string
}

const form = useForm<ShopFormPayload>(
  {
    name: props.shop?.name ?? null,
    type: props.shop?.type ?? 'web',
    domain: props.shop?.domain ?? null,
    smtp_host: props.shop?.smtp_config?.host ?? '',
    smtp_port: props.shop?.smtp_config?.port ?? '',
    smtp_username: props.shop?.smtp_config?.username ?? '',
    smtp_password: '',
    smtp_encryption: props.shop?.smtp_config?.encryption ?? '',
    smtp_from_address: props.shop?.smtp_config?.from_address ?? '',
    smtp_from_name: props.shop?.smtp_config?.from_name ?? ''
  },
  {
    name: [required()],
    type: [required()]
  }
)

// Glovo shops take orders through the Glovo webhook: no storefront domain,
// no content languages to pick, no client auth — the backend REJECTS those
// fields for type=glovo.
const isGlovo = computed(() => form.payload.type === 'glovo')

// SMTP is configured only when a host is entered; otherwise smtp_config is sent as null.
const hasSmtp = computed(() => Boolean((form.payload.smtp_host ?? '').trim()))

// The domain is required for web shops only; SMTP fields become required once a host is set.
watch(
  [isGlovo, hasSmtp],
  ([glovo, smtp]) => {
    const rules: Record<string, Rule[]> = { name: [required()], type: [required()] }
    if (!glovo) rules.domain = [required()]
    if (!glovo && smtp) {
      rules.smtp_port = [required()]
      rules.smtp_from_address = [required(), email()]
    }
    form.setRules(rules)
  },
  { immediate: true }
)

// Ordered selection: the FIRST language is the shop's default one.
const selectedLanguages = ref<string[]>([...(props.shop?.languages ?? ['uk'])])
const selectedAuthMethods = ref<ShopAuthMethod[]>([...(props.shop?.auth_methods ?? ['phone_otp'])])

function isLanguageSelected(locale: string): boolean {
  return selectedLanguages.value.includes(locale)
}

function toggleLanguage(locale: string): void {
  if (isLanguageSelected(locale)) {
    selectedLanguages.value = selectedLanguages.value.filter((item) => item !== locale)
  } else {
    selectedLanguages.value = [...selectedLanguages.value, locale]
  }
}

function moveLanguage(locale: string, direction: -1 | 1): void {
  const list = [...selectedLanguages.value]
  const index = list.indexOf(locale)
  const target = index + direction
  if (index < 0 || target < 0 || target >= list.length) return
  ;[list[index], list[target]] = [list[target]!, list[index]!]
  selectedLanguages.value = list
}

function isAuthMethodSelected(method: ShopAuthMethod): boolean {
  return selectedAuthMethods.value.includes(method)
}

function toggleAuthMethod(method: ShopAuthMethod): void {
  if (isAuthMethodSelected(method)) {
    selectedAuthMethods.value = selectedAuthMethods.value.filter((item) => item !== method)
  } else {
    selectedAuthMethods.value = [...selectedAuthMethods.value, method]
  }
}

// Server-side 422 for array fields land here (no ValidationField wraps them).
function firstError(field: string): string | null {
  const messages = form.errors[field]
  const first = messages?.[0]
  return typeof first === 'string' ? first : null
}

// Builds the smtp_config payload fragment: null clears the config; password is
// only included when the user actually typed one (blank on edit = keep the stored one).
function buildSmtpConfigPayload() {
  if (!hasSmtp.value) return null

  const username = (form.payload.smtp_username ?? '').trim()
  const password = (form.payload.smtp_password ?? '').trim()
  const encryption = (form.payload.smtp_encryption ?? '').trim()
  const fromName = (form.payload.smtp_from_name ?? '').trim()

  return {
    host: (form.payload.smtp_host ?? '').trim(),
    port: Number(form.payload.smtp_port) || 0,
    ...(username ? { username } : {}),
    ...(password ? { password } : {}),
    ...(encryption ? { encryption: encryption as ShopSmtpEncryption } : {}),
    from_address: (form.payload.smtp_from_address ?? '').trim(),
    ...(fromName ? { from_name: fromName } : {})
  }
}

const isPending = computed(() => createShop.isPending.value || updateShop.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  if (!isGlovo.value && selectedLanguages.value.length === 0) {
    form.addError('languages', 'Оберіть хоча б одну мову.')
    return
  }
  if (!isGlovo.value && selectedAuthMethods.value.length === 0) {
    form.addError('auth_methods', 'Оберіть хоча б один метод входу.')
    return
  }

  // Glovo: storefront fields are prohibited by the backend — send none (no SMTP either).
  const payload = isGlovo.value
    ? {
        name: form.payload.name ?? '',
        type: 'glovo' as ShopType
      }
    : {
        name: form.payload.name ?? '',
        type: 'web' as ShopType,
        domain: form.payload.domain ?? '',
        languages: selectedLanguages.value,
        auth_methods: selectedAuthMethods.value,
        smtp_config: buildSmtpConfigPayload()
      }

  try {
    const response = props.shop
      ? await updateShop.mutateAsync({ id: props.shop.id, payload, form })
      : await createShop.mutateAsync({ payload, form })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <FormTextField v-model="form.payload.name" name="name" label="Назва" placeholder="Назва магазину" :auto-focus="!isEdit" />

    <Select v-model="form.payload.type" name="type" label="Тип" :options="TYPE_OPTIONS" />

    <!-- Glovo shops have their own settings: orders arrive via the Glovo webhook. -->
    <div v-if="isGlovo" class="flex flex-col gap-1.5 rounded-lg border border-amber-200 bg-amber-50/70 p-4">
      <p class="text-sm font-medium text-amber-800">Магазин Glovo</p>
      <p class="text-sm text-amber-700">
        Замовлення надходять через вебхук Glovo — домен, мови та клієнтська авторизація не застосовуються. Точки
        Glovo привʼязуються до кухонь (поле «Glovo store ID»), коди товарів — у каталозі (коди агрегаторів).
      </p>
    </div>

    <FormTextField v-if="!isGlovo" v-model="form.payload.domain" name="domain" label="Домен" placeholder="shop.example.com" />

    <div v-if="!isGlovo" class="flex flex-col gap-2">
      <span class="text-sm font-medium text-slate-700">Мови</span>
      <p class="text-xs text-slate-400">Перша мова у списку — дефолтна для магазину.</p>

      <div class="flex flex-col gap-1 rounded-lg border border-slate-200 p-2">
        <div
          v-for="locale in AVAILABLE_LANGUAGES"
          :key="locale"
          class="flex h-10 items-center gap-1 rounded-md px-1.5 transition-colors hover:bg-slate-50"
        >
          <Checkbox
            :model-value="isLanguageSelected(locale)"
            label-class="w-8 font-medium uppercase"
            @update:model-value="toggleLanguage(locale)"
          >
            {{ locale }}
          </Checkbox>

          <template v-if="isLanguageSelected(locale)">
            <span
              v-if="selectedLanguages[0] === locale"
              class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700"
            >
              Дефолтна
            </span>
            <span class="ml-auto flex items-center gap-0.5">
              <ActionButton
                :icon="ArrowUpIcon"
                :disabled="selectedLanguages.indexOf(locale) === 0"
                @click="moveLanguage(locale, -1)"
              >
                Підняти мову вище
              </ActionButton>
              <ActionButton
                :icon="ArrowDownIcon"
                :disabled="selectedLanguages.indexOf(locale) === selectedLanguages.length - 1"
                @click="moveLanguage(locale, 1)"
              >
                Опустити мову нижче
              </ActionButton>
            </span>
          </template>
        </div>
      </div>
      <p v-if="firstError('languages')" class="text-xs text-rose-600">{{ firstError('languages') }}</p>
    </div>

    <div v-if="!isGlovo" class="flex flex-col gap-2">
      <span class="text-sm font-medium text-slate-700">Методи входу клієнтів</span>
      <div class="flex flex-col gap-1 rounded-lg border border-slate-200 p-2">
        <Checkbox
          v-for="option in AUTH_METHOD_OPTIONS"
          :key="option.value"
          :model-value="isAuthMethodSelected(option.value)"
          class="h-10 rounded-md px-1.5 transition-colors hover:bg-slate-50"
          @update:model-value="toggleAuthMethod(option.value)"
        >
          {{ option.label }}
        </Checkbox>
      </div>
      <p v-if="firstError('auth_methods')" class="text-xs text-rose-600">{{ firstError('auth_methods') }}</p>
    </div>

    <!-- SMTP is a storefront concern only — Glovo shops send no client email. -->
    <div v-if="!isGlovo" class="flex flex-col gap-4 rounded-lg border border-slate-200 p-4">
      <div>
        <span class="text-sm font-medium text-slate-700">SMTP (пошта магазину)</span>
        <p class="mt-0.5 text-xs text-slate-400">Залиште хост порожнім, щоб не надсилати пошту через власний сервер.</p>
      </div>

      <FormTextField v-model="form.payload.smtp_host" name="smtp_host" label="Хост" placeholder="smtp.example.com" />

      <div class="grid grid-cols-2 gap-4">
        <FormTextField v-model="form.payload.smtp_port" name="smtp_port" label="Порт" type="number" min="1" max="65535" placeholder="587" />
        <Select v-model="form.payload.smtp_encryption" name="smtp_encryption" label="Шифрування" :options="ENCRYPTION_OPTIONS" />
      </div>

      <div class="grid grid-cols-2 gap-4">
        <FormTextField v-model="form.payload.smtp_username" name="smtp_username" label="Користувач" placeholder="user@example.com" />
        <div class="flex flex-col gap-1.5">
          <FormTextField
            v-model="form.payload.smtp_password"
            name="smtp_password"
            label="Пароль"
            type="password"
            autocomplete="new-password"
            :placeholder="isEdit ? 'Не змінювати' : ''"
          />
          <p v-if="isEdit" class="text-xs text-slate-400">Залиште порожнім, щоб зберегти поточний пароль.</p>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <FormTextField
          v-model="form.payload.smtp_from_address"
          name="smtp_from_address"
          label="Email відправника"
          type="email"
          placeholder="noreply@example.com"
        />
        <FormTextField v-model="form.payload.smtp_from_name" name="smtp_from_name" label="Ім'я відправника" placeholder="Назва магазину" />
      </div>
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити магазин' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
