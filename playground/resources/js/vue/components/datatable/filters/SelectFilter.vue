<template>
  <input
    v-if="multiple"
    v-model="query"
    class="filter-query"
    :aria-label="`Find ${title} options`"
    placeholder="Find an option…"
  />
  <fieldset class="filter-options">
    <legend class="sr-only">{{ title }}</legend>
    <label v-for="option in visibleOptions" :key="option.value" class="filter-option">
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

const props = defineProps<DataTableSelectFilterControl>()
defineOptions({ inheritAttrs: false })
const group = useId()
const query = ref('')
const selected = computed(() => selectedValues(props))
const visibleOptions = computed(() =>
  props.options.filter((option) =>
    option.label.toLowerCase().includes(query.value.trim().toLowerCase()),
  ),
)
</script>
