<template>
  <fieldset class="grid gap-2">
    <legend class="sr-only">{{ title }}</legend>
    <label>
      Comparison
      <select
        v-model="comparison"
        class="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
      >
        <option
          v-for="option in comparisonOptions(inputType)"
          :key="option.value"
          :value="option.value"
        >
          {{ option.label }}
        </option>
      </select>
    </label>
    <template v-if="isInterval">
      <label
        >From
        <input v-bind="from" class="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
      /></label>
      <label
        >To
        <input v-bind="to" class="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
      /></label>
    </template>
    <label v-else
      >{{ inputType === 'date' ? 'Date' : 'Value' }}
      <input v-bind="operand" class="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
    /></label>
  </fieldset>
</template>

<script setup lang="ts">
import type { DataTableRangeFilterControl } from '@merq/datatable/vue'
import { computed } from 'vue'
import { comparisonOptions } from '../../../../filterPresentation'

/**
 * Range control supplied by the table.
 */
const props = defineProps<DataTableRangeFilterControl>()
defineOptions({ inheritAttrs: false })
/**
 * Operator bound to the comparison selector.
 */
const comparison = computed({ get: () => props.operator, set: (value) => props.setOperator(value) })
</script>
