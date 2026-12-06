<template>
  <PopoverRoot>
    <PopoverTrigger class="filter-trigger" :data-filter="filter.name">
      <span class="filter-plus" aria-hidden="true">+</span>
      {{ filter.title }}
      <span v-if="summary" class="filter-summary">{{ summary }}</span>
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        class="filter-panel"
        align="start"
        :side-offset="6"
        :collision-padding="8"
        :aria-labelledby="titleId"
      >
        <h2 :id="titleId" class="filter-title">{{ filter.title }}</h2>
        <slot />
        <PopoverClose v-if="summary" class="filter-clear" @click="filter.clear"
          >Clear selection</PopoverClose
        >
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup lang="ts">
import { PopoverRoot, PopoverClose, PopoverContent, PopoverPortal, PopoverTrigger } from 'reka-ui'
import type { DataTableFilterControl } from '@merq/datatable/vue/reka'
import { computed, useId } from 'vue'
import { filterSummary } from '../../../../filterPresentation'

const props = defineProps<{ filter: DataTableFilterControl }>()
const summary = computed(() => filterSummary(props.filter))
const titleId = useId()
</script>
