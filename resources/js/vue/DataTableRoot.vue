<template>
  <DataTableModel v-bind="props" @update:selection="emit('update:selection', $event)" v-slot="state"
    ><slot v-bind="state"
  /></DataTableModel>
</template>

<script setup lang="ts" generic="ResourceValue = unknown">
import { usePrimitive } from '@ui-sdk/vue/primitive'
import { tablePrimitive } from '../shared/primitive'
import type { DataTableSelectionValue } from '../shared'
import DataTableModel from './DataTableModel.vue'
import type { DataTableRootProps, DataTableRootSlotProps } from './types'

const props = defineProps<DataTableRootProps<ResourceValue>>()
const emit = defineEmits<{ 'update:selection': [value: DataTableSelectionValue] }>()
defineSlots<{ default: (props: DataTableRootSlotProps<ResourceValue>) => unknown }>()
usePrimitive(tablePrimitive, () => ({}))
</script>
