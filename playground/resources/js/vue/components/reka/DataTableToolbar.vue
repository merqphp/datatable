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
    <DataTableClearFilterButton class="rounded px-2 py-1 text-sm text-slate-600 hover:bg-slate-50"
      >Clear filters</DataTableClearFilterButton
    >
    <DataTableSettings v-if="commands.layout" :layout="commands.layout" />
    <DataTableActions :actions="commands.actions()" />
    <span v-if="commands.error" role="alert">{{ commands.error }}</span>
  </div>
</template>

<script setup lang="ts">
import DataTableSettings from './DataTableSettings.vue'
import DataTableActions from '../DataTableActions.vue'
import FilterPopover from './filters/FilterPopover.vue'
import {
  useDataTableCommands,
  DataTableClearFilterButton,
  DataTableFilter,
  DataTableFilters,
  DataTableSearchInput,
} from '@merq/datatable/vue/reka'

const commands = useDataTableCommands()
</script>
