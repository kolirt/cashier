<script lang="ts" setup>
import { CheckIcon } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'

import { cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { ColorPickerProps } from './interface'

const HEX_RE = /^#[0-9a-f]{6}$/i

// Swatch-based color picker (map polygons etc.): preset circles + a hex field
// for a custom value. The model always holds a `#rrggbb` string.
// (The default preset list is inlined — `defineProps` defaults are hoisted and
// cannot reference locally declared variables.)
const props = withDefaults(defineProps<ColorPickerProps>(), {
  presets: () => [
    '#4f46e5', // indigo
    '#0284c7', // sky
    '#0d9488', // teal
    '#16a34a', // green
    '#ca8a04', // yellow
    '#ea580c', // orange
    '#dc2626', // red
    '#db2777', // pink
    '#9333ea', // purple
    '#475569' // slate
  ]
})

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<string>({ default: '#4f46e5' })

// The hex field edits a draft: the model only takes valid `#rrggbb` values.
const hexDraft = ref(model.value)

watch(model, (value) => {
  hexDraft.value = value
})

function onHexInput() {
  const normalized = hexDraft.value.trim().startsWith('#') ? hexDraft.value.trim() : `#${hexDraft.value.trim()}`
  if (HEX_RE.test(normalized)) model.value = normalized.toLowerCase()
}

const isCustom = computed(() => !props.presets.includes(model.value))
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ disabled, loading }">
      <div
        :class="
          cn('flex flex-wrap items-center gap-2', {
            'pointer-events-none opacity-50': disabled || loading
          })
        "
      >
        <button
          v-for="preset in props.presets"
          :key="preset"
          type="button"
          :aria-label="`Колір ${preset}`"
          :aria-pressed="model === preset"
          class="flex size-8 cursor-pointer items-center justify-center rounded-full transition-transform hover:scale-110 focus-visible:ring-2 focus-visible:ring-indigo-500/50 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-95"
          :style="{ backgroundColor: preset }"
          @click="model = preset"
        >
          <CheckIcon v-if="model === preset" :size="15" stroke-width="3" class="text-white drop-shadow" />
        </button>

        <!-- Custom hex -->
        <div
          :class="
            cn(
              'ml-1 flex h-9 items-center gap-1.5 rounded-lg border bg-white px-2.5 transition-colors',
              isCustom ? 'border-indigo-400 ring-2 ring-indigo-500/20' : 'border-slate-300'
            )
          "
        >
          <span class="size-4 shrink-0 rounded-full border border-slate-200" :style="{ backgroundColor: model }" />
          <input
            v-model="hexDraft"
            type="text"
            spellcheck="false"
            aria-label="Власний колір (hex)"
            class="w-20 bg-transparent font-mono text-xs text-slate-700 uppercase focus:outline-none"
            placeholder="#4F46E5"
            @input="onHexInput"
            @blur="hexDraft = model"
          />
        </div>
      </div>
    </template>
  </FormField>
</template>
