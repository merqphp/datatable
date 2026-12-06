<template>
  <div role="status" class="text-center text-sm text-gray-600">
    <DataTableEmptyTable>
      <p class="py-6">No records yet.</p>
    </DataTableEmptyTable>
    <DataTableEmptyResults>
      <div class="space-y-2 py-6">
        <p>No matching records.</p>
        <DataTableClearFilterButton
          include-search
          class="rounded px-2 py-1 font-medium text-gray-900 underline hover:bg-gray-100"
        >
          Clear search and filters
        </DataTableClearFilterButton>
      </div>
    </DataTableEmptyResults>
  </div>
</template>

<script setup lang="ts">
import {
  DataTableClearFilterButton,
  DataTableEmptyResults,
  DataTableEmptyTable,
} from '@merq/datatable/vue/reka'
</script>
