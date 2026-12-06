<template>
  <Popover presentation="popover">
    <PopoverTrigger
      class="inline-flex min-h-8 max-w-full items-center gap-2 rounded-md border border-dashed border-slate-400 bg-white px-2.5 text-sm font-medium hover:bg-slate-50"
      :data-filter="filter.name"
    >
      <span
        class="inline-flex size-4 shrink-0 items-center justify-center rounded-full border border-current text-sm leading-none text-slate-500"
        aria-hidden="true"
        >+</span
      >
      {{ filter.title }}
      <span
        v-if="summary"
        class="truncate rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-700"
        >{{ summary }}</span
      >
    </PopoverTrigger>
    <PopoverContent
      class="z-50 grid w-64 max-w-[calc(100vw-1rem)] gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
      align="start"
      :side-offset="6"
      :collision-padding="8"
    >
      <PopoverTitle class="font-semibold">{{ filter.title }}</PopoverTitle>
      <slot />
      <PopoverClose
        v-if="summary"
        class="border-t border-slate-200 pt-2 text-sm text-slate-600 hover:text-slate-950"
        @click="filter.clear"
        >Clear selection</PopoverClose
      >
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import {
  Popover,
  PopoverClose,
  PopoverContent,
  PopoverTitle,
  PopoverTrigger,
} from '@ui-sdk/vue/popover'
import type { DataTableFilterControl } from '@merq/datatable/vue'
import { computed } from 'vue'
import { filterSummary } from '../../../../filterPresentation'

/**
 * Filter shown in the popover.
 */
const props = defineProps<{ filter: DataTableFilterControl }>()
/**
 * Selection summary shown beside the filter title.
 */
const summary = computed(() => filterSummary(props.filter))
</script>
