<template>
  <UsersLayout frontend="vue" :source="source" :active="active" :inactive="inactive">
    <DataTable
      :table="users"
      :default-selection="defaultSelection"
      :reload-only="['users']"
      aria-label="Users"
    />
  </UsersLayout>
</template>

<script setup lang="ts">
import type { DataTableRootProps, DataTableValue } from '@merq/datatable/vue'
import type { Source } from '../../examples'
import type { User } from '../../types'
import UsersLayout from '../components/UsersLayout.vue'
import DataTable from '../components/datatable/DataTable.vue'

defineProps<{
  users: DataTableValue<User>
  active?: DataTableValue
  inactive?: DataTableValue
  source: Source
  defaultSelection?: DataTableRootProps['defaultSelection']
}>()
</script>
