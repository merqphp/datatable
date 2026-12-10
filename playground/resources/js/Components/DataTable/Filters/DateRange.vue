<template>
  <NumberRange v-bind="props" />
</template>

<script setup lang="ts">
import type { DataTableRangeFilterControl } from '@merq/datatable/vue'
import NumberRange from './NumberRange.vue'

const props = defineProps<DataTableRangeFilterControl>()
</script>
