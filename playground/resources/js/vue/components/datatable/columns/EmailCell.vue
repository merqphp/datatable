<template>
  <span class="underline underline-offset-4">{{ label }}</span>
</template>

<script setup lang="ts">
defineProps<{ label: string }>()
</script>
