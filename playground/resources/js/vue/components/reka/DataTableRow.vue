<template>
  <Row :row="row" class="border-b border-gray-200" v-slot="{ cells }">
    <DataTableCell v-for="cell in cells" :key="cell.column" :cell="cell" />
  </Row>
</template>

<script setup lang="ts">
import { DataTableRow as Row, type DataTableRowValue } from '@merq/datatable/vue/reka'
import DataTableCell from './DataTableCell.vue'

defineProps<{ row: DataTableRowValue }>()
</script>
