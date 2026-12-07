<script lang="ts" setup>
import { refDebounced } from '@vueuse/core'
import { CheckIcon, ChevronDownIcon, SearchIcon, UserIcon, XIcon } from 'lucide-vue-next'
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import { computed, ref, watch } from 'vue'

import { FormField, delegateFormFieldProps, type FormFieldProps } from '@/07-shared/ui'
import { cn } from '@/07-shared/utils'

import type { Client } from '../api'
import { useClientQuery } from '../model/query/useClientQuery'
import { useClientsQuery } from '../model/query/useClientsQuery'

interface ClientSelectProps extends FormFieldProps {
  id?: string
  // Restricts the search to clients of this shop; null/undefined disables the picker.
  shopId?: string | null
  placeholder?: string
  searchPlaceholder?: string
  emptyLabel?: string
  clearable?: boolean
}

// Searchable single-client picker (name/phone/email) scoped to a shop.
// Model carries the selected client id; null = no client (bearer/anonymous).
const props = withDefaults(defineProps<ClientSelectProps>(), {
  placeholder: 'Оберіть клієнта…',
  searchPlaceholder: 'Пошук за іменем, телефоном або email…',
  emptyLabel: 'Нічого не знайдено',
  clearable: true
})

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<string | null>({ default: null })

const open = ref(false)
const searchInput = ref('')
const search = refDebounced(searchInput, 300)

function clientLabel(client: Pick<Client, 'name' | 'phone' | 'email'>): string {
  return client.name || client.phone || client.email || 'Клієнт без імені'
}

function clientHint(client: Client): string | null {
  const parts = [client.phone, client.email].filter((part): part is string => Boolean(part) && part !== client.name)
  return parts.length > 0 ? parts.join(' · ') : null
}

const listQuery = useClientsQuery(() => ({
  page: 1,
  perPage: 20,
  shop_id: props.shopId ?? undefined,
  search: search.value.trim() || undefined,
  is_active: true
}))

const options = computed(() => listQuery.data.value?.items ?? [])

// Resolves the label for an already-selected client (edit mode) even before it
// appears in the current search results.
const selectedClientQuery = useClientQuery(() => model.value ?? '', {
  enabled: computed(() => Boolean(model.value))
})

const selectedFromList = computed(() => options.value.find((client) => client.id === model.value) ?? null)
const selectedClient = computed(() => selectedFromList.value ?? selectedClientQuery.data.value ?? null)

// Clear the search box on close so reopening starts from the full list.
watch(open, (isOpen) => {
  if (!isOpen) searchInput.value = ''
})

function select(client: Client) {
  model.value = client.id
  open.value = false
}

function clear() {
  model.value = null
}
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, firstError, disabled, loading }">
      <PopoverRoot v-model:open="open">
        <div class="relative">
          <PopoverTrigger
            :id="props.id ?? slotId"
            :disabled="disabled || loading"
            :aria-invalid="Boolean(firstError)"
            :class="
              cn(
                'flex h-11 w-full cursor-pointer items-center justify-between gap-2 rounded-lg border bg-white px-3.5 text-left text-sm transition-colors focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60',
                firstError
                  ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30'
                  : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/30'
              )
            "
          >
            <span v-if="!selectedClient" class="text-slate-400">{{ props.placeholder }}</span>
            <span v-else class="flex min-w-0 items-center gap-2">
              <UserIcon :size="15" class="shrink-0 text-indigo-500" />
              <span class="truncate font-medium text-slate-900">{{ clientLabel(selectedClient) }}</span>
            </span>
            <ChevronDownIcon
              :size="16"
              class="shrink-0 text-slate-400 transition-transform duration-150"
              :class="open ? 'rotate-180' : ''"
            />
          </PopoverTrigger>

          <button
            v-if="props.clearable && model && !disabled && !loading"
            type="button"
            aria-label="Прибрати клієнта"
            class="absolute top-1/2 right-9 flex size-6 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
            @click.stop="clear"
          >
            <XIcon :size="14" />
          </button>
        </div>

        <PopoverPortal>
          <PopoverContent
            :side-offset="6"
            align="start"
            class="z-50 w-(--reka-popper-anchor-width) overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg shadow-slate-900/5"
          >
            <div class="relative border-b border-slate-100">
              <SearchIcon :size="14" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
              <input
                v-model="searchInput"
                type="search"
                :placeholder="props.searchPlaceholder"
                aria-label="Пошук клієнтів"
                class="h-10 w-full bg-transparent pr-3 pl-8.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
              />
            </div>

            <ul class="flex max-h-64 flex-col gap-0.5 overflow-y-auto p-1">
              <li v-if="listQuery.isPending.value" class="px-2.5 py-3 text-center text-sm text-slate-400">
                Завантаження…
              </li>
              <li v-else-if="options.length === 0" class="px-2.5 py-3 text-center text-sm text-slate-400">
                {{ props.emptyLabel }}
              </li>
              <li v-for="client in options" :key="client.id">
                <button
                  type="button"
                  class="flex w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-sm text-slate-700 transition-colors hover:bg-indigo-50 hover:text-indigo-700"
                  @click="select(client)"
                >
                  <span
                    :class="
                      cn(
                        'flex size-4.5 shrink-0 items-center justify-center rounded-full border transition-colors',
                        client.id === model ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white'
                      )
                    "
                  >
                    <CheckIcon v-if="client.id === model" :size="11" stroke-width="3" />
                  </span>
                  <span class="flex min-w-0 flex-col">
                    <span class="truncate font-medium">{{ clientLabel(client) }}</span>
                    <span v-if="clientHint(client)" class="truncate text-xs text-slate-400">{{ clientHint(client) }}</span>
                  </span>
                </button>
              </li>
            </ul>
          </PopoverContent>
        </PopoverPortal>
      </PopoverRoot>
    </template>
  </FormField>
</template>
