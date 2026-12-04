<template>
  <UsersLayout variant="Reka UI" :empty="users.rows.length === 0">
    <DataTable :table="users" :reload-only="['users']" aria-label="Users" />
  </UsersLayout>
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue/reka'
import type { User } from '../../../types'
import UsersLayout from '../../components/UsersLayout.vue'
import DataTable from '../../components/reka/DataTable.vue'

defineProps<{ users: DataTableValue<User> }>()
</script>
