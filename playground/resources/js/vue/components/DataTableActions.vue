<template>
  <span v-for="action in actions" :key="action.name" class="inline-flex items-center gap-2 text-sm">
    <span
      v-if="action.confirming"
      role="group"
      :aria-label="action.label"
      class="inline-flex items-center gap-2"
    >
      {{ action.confirmation }}
      <button type="button" class="underline" @click="action.cancel">Cancel</button>
      <button type="button" class="font-semibold" @click="action.confirm">Confirm</button>
    </span>
    <a
      v-else-if="action.type === 'link'"
      class="underline"
      :href="action.href"
      @click="action.activate"
      >{{ action.label }}</a
    >
    <button
      v-else
      type="button"
      class="rounded border px-2 py-1"
      :disabled="action.disabled"
      @click="action.activate"
    >
      {{ action.label }}
    </button>
  </span>
</template>

<script setup lang="ts">
import type { TableActionControl } from '@merq/datatable/vue'

defineProps<{ actions: TableActionControl[] }>()
</script>
