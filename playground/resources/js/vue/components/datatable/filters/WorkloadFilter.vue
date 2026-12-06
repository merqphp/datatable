<template>
  <fieldset v-if="modelValue" class="grid gap-2">
    <label
      >Activity
      <select
        :value="modelValue.activity"
        @change="update({ ...modelValue, activity: ($event.target as HTMLSelectElement).value })"
      >
        <option value="any">Any activity</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </label>
    <label
      >Minimum projects
      <input
        type="number"
        min="0"
        :value="modelValue.projects.min"
        @input="
          update({ ...modelValue, projects: { min: ($event.target as HTMLInputElement).value } })
        "
      />
    </label>
  </fieldset>
</template>

<script setup lang="ts">
import type { DataTableCustomFilterControl } from '@merq/datatable/vue'
import type { WorkloadValue } from '../../../../filterPresentation'

defineProps<DataTableCustomFilterControl<WorkloadValue>>()
</script>
