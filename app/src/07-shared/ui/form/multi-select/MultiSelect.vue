<script lang="ts" setup>
import { CheckIcon, ChevronDownIcon, SearchIcon, XIcon } from 'lucide-vue-next'
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import { computed, ref } from 'vue'

import { cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { SelectOption } from '../select'
import type { MultiSelectProps } from './interface'

// Multi-value picker: a chip field opening a searchable checklist popover.
// The model carries the selected option values.
const props = withDefaults(defineProps<MultiSelectProps>(), {
  placeholder: 'Оберіть…',
  searchPlaceholder: 'Пошук…',
  emptyLabel: 'Нічого не знайдено'
})

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<Array<string | number>>({ default: () => [] })

const open = ref(false)
const search = ref('')

const optionsByValue = computed(() => new Map(props.options.map((option) => [option.value, option])))

const selected = computed<SelectOption[]>(
  () =>
    model.value
      .map((value) => optionsByValue.value.get(value))
      .filter((option): option is SelectOption => Boolean(option))
)

const filteredOptions = computed(() => {
  const query = search.value.trim().toLowerCase()
  if (!query) return props.options
  return props.options.filter((option) => option.label.toLowerCase().includes(query))
})

function isSelected(option: SelectOption): boolean {
  return option.value !== null && model.value.includes(option.value)
}

function toggle(option: SelectOption) {
  if (option.value === null || option.disabled) return
  model.value = isSelected(option)
    ? model.value.filter((value) => value !== option.value)
    : [...model.value, option.value]
}

function remove(option: SelectOption) {
  model.value = model.value.filter((value) => value !== option.value)
}
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, firstError, disabled, loading }">
      <PopoverRoot v-model:open="open">
        <PopoverTrigger
          :id="props.id ?? slotId"
          :disabled="disabled || loading"
          :aria-invalid="Boolean(firstError)"
          :class="
            cn(
              'flex min-h-11 w-full cursor-pointer items-center justify-between gap-2 rounded-lg border bg-white px-3 py-1.5 text-left text-sm transition-colors focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60',
              firstError
                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30'
                : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500/30'
            )
          "
        >
          <span v-if="selected.length === 0" class="text-slate-400">{{ props.placeholder }}</span>
          <span v-else class="flex flex-wrap items-center gap-1.5">
            <span
              v-for="option in selected"
              :key="String(option.value)"
              class="flex items-center gap-1 rounded-md bg-indigo-50 py-0.5 pr-1 pl-2 text-xs font-medium text-indigo-700"
            >
              {{ option.label }}
              <span
                role="button"
                tabindex="0"
                :aria-label="`Прибрати ${option.label}`"
                class="flex size-4 cursor-pointer items-center justify-center rounded-sm transition-colors hover:bg-indigo-100"
                @click.stop="remove(option)"
                @keydown.enter.stop.prevent="remove(option)"
              >
                <XIcon :size="11" stroke-width="2.5" />
              </span>
            </span>
          </span>
          <ChevronDownIcon
            :size="16"
            class="shrink-0 text-slate-400 transition-transform duration-150"
            :class="open ? 'rotate-180' : ''"
          />
        </PopoverTrigger>

        <PopoverPortal>
          <PopoverContent
            :side-offset="6"
            align="start"
            class="z-50 w-(--reka-popper-anchor-width) overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg shadow-slate-900/5"
          >
            <div class="relative border-b border-slate-100">
              <SearchIcon :size="14" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
              <input
                v-model="search"
                type="search"
                :placeholder="props.searchPlaceholder"
                aria-label="Пошук опцій"
                class="h-9 w-full bg-transparent pr-3 pl-8.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
              />
            </div>

            <ul class="flex max-h-56 flex-col gap-0.5 overflow-y-auto p-1">
              <li v-if="filteredOptions.length === 0" class="px-2.5 py-2 text-sm text-slate-400">
                {{ props.emptyLabel }}
              </li>
              <li v-for="option in filteredOptions" :key="String(option.value)">
                <button
                  type="button"
                  :disabled="option.disabled"
                  class="flex w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-sm text-slate-700 transition-colors hover:bg-indigo-50 hover:text-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                  @click="toggle(option)"
                >
                  <span
                    :class="
                      cn(
                        'flex size-4.5 shrink-0 items-center justify-center rounded border transition-colors',
                        isSelected(option) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white'
                      )
                    "
                  >
                    <CheckIcon v-if="isSelected(option)" :size="12" stroke-width="3" />
                  </span>
                  <span class="truncate">{{ option.label }}</span>
                </button>
              </li>
            </ul>
          </PopoverContent>
        </PopoverPortal>
      </PopoverRoot>
    </template>
  </FormField>
</template>
