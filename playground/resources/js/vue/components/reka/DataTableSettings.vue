<template>
  <PopoverRoot>
    <PopoverTrigger
      type="button"
      class="inline-flex min-h-8 items-center rounded-md border border-gray-300 bg-white px-2.5 text-sm font-medium hover:bg-slate-50"
      >Table settings</PopoverTrigger
    >
    <PopoverPortal>
      <PopoverContent
        align="end"
        :side-offset="6"
        :collision-padding="8"
        :aria-labelledby="titleId"
        class="z-50 grid w-64 max-w-[calc(100vw-1rem)] gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
      >
        <h2 :id="titleId" class="font-semibold">Table settings</h2>
        <DataTableSettingsFields :layout="layout" :close-button="PopoverClose" />
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup lang="ts">
import type { TableLayoutControl } from '@merq/datatable/vue/reka'
import { PopoverRoot, PopoverPortal, PopoverTrigger, PopoverContent, PopoverClose } from 'reka-ui'
import { useId } from 'vue'
import DataTableSettingsFields from '../DataTableSettingsFields.vue'

const titleId = useId()

defineProps<{ layout: TableLayoutControl }>()
</script>
