<template>
  <input
    v-if="multiple"
    v-model="query"
    class="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
    :aria-label="`Find ${title} options`"
    placeholder="Find an option…"
  />
  <fieldset class="grid max-h-56 gap-0.5 overflow-y-auto">
    <legend class="sr-only">{{ title }}</legend>
    <label
      v-for="option in visibleOptions"
      :key="option.value"
      class="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 hover:bg-slate-50 focus-within:bg-slate-50"
    >
      <input
        :type="multiple ? 'checkbox' : 'radio'"
        :name="group"
        :value="option.value"
        :checked="selected.includes(option.value)"
        @change="chooseOption(props, option.value)"
      />
      {{ option.label }}
    </label>
    <p v-if="!visibleOptions.length" class="px-2 py-1 text-slate-500">No matching options.</p>
  </fieldset>
</template>

<script setup lang="ts">
import type { DataTableSelectFilterControl } from '@merq/datatable/vue'
import { computed, ref, useId } from 'vue'
import { chooseOption, selectedValues } from '../../../../filterPresentation'

/**
 * Selection control supplied by the table.
 */
const props = defineProps<DataTableSelectFilterControl>()
defineOptions({ inheritAttrs: false })
/**
 * Name shared by this filter’s option inputs.
 */
const group = useId()
/**
 * Search text used to narrow the visible options.
 */
const query = ref('')
/**
 * Option keys selected in this filter.
 */
const selected = computed(() => selectedValues(props))
/**
 * Options matching the local search text.
 */
const visibleOptions = computed(() =>
  props.options.filter((option) =>
    option.label.toLowerCase().includes(query.value.trim().toLowerCase()),
  ),
)
</script>
