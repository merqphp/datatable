<template>
  <Popover presentation="popover">
    <PopoverTrigger class="filter-trigger" :data-filter="filter.name">
      <span class="filter-plus" aria-hidden="true">+</span>
      {{ filter.title }}
      <span v-if="summary" class="filter-summary">{{ summary }}</span>
    </PopoverTrigger>
    <PopoverContent class="filter-panel" align="start" :side-offset="6" :collision-padding="8">
      <PopoverTitle class="filter-title">{{ filter.title }}</PopoverTitle>
      <slot />
      <PopoverClose v-if="summary" class="filter-clear" @click="filter.clear"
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

const props = defineProps<{ filter: DataTableFilterControl }>()
const summary = computed(() => filterSummary(props.filter))
</script>
