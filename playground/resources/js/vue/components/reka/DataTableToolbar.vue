<template>
  <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <DataTableSearchInput
      aria-label="Search"
      placeholder="Search…"
      class="rounded-md border border-gray-300 px-2 py-1.5"
    />
    <DataTableFilters v-slot="{ filters }">
      <FilterPopover v-for="filter in filters" :key="filter.name" :filter="filter">
        <DataTableFilter :filter="filter" />
      </FilterPopover>
    </DataTableFilters>
    <DataTableClearFilterButton class="filter-reset">Clear filters</DataTableClearFilterButton>
  </div>
</template>

<script setup lang="ts">
import FilterPopover from './filters/FilterPopover.vue'
import {
  DataTableClearFilterButton,
  DataTableFilter,
  DataTableFilters,
  DataTableSearchInput,
} from '@merq/datatable/vue/reka'
</script>
