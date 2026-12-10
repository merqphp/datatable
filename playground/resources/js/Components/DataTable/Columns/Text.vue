<template>
  {{ value ?? placeholder }}
</template>

<script setup lang="ts">
const { value, placeholder = '—' } = defineProps<{
  value: string | number | null
  placeholder?: string
}>()
</script>
