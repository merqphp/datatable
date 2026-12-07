<template>
  <Popover presentation="popover">
    <PopoverTrigger
      type="button"
      class="inline-flex min-h-8 items-center rounded-md border border-gray-300 bg-white px-2.5 text-sm font-medium hover:bg-slate-50"
      >Table settings</PopoverTrigger
    >
    <PopoverContent
      align="end"
      :side-offset="6"
      :collision-padding="8"
      initial-focus="input"
      class="z-50 grid w-64 max-w-[calc(100vw-1rem)] gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
    >
      <PopoverTitle class="font-semibold">Table settings</PopoverTitle>
      <DataTableSettingsFields :layout="layout" :close-button="PopoverClose" />
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import type { TableLayoutControl } from '@merq/datatable/vue'
import {
  Popover,
  PopoverTrigger,
  PopoverContent,
  PopoverTitle,
  PopoverClose,
} from '@ui-sdk/vue/popover'
import DataTableSettingsFields from '../DataTableSettingsFields.vue'

defineProps<{ layout: TableLayoutControl }>()
</script>
