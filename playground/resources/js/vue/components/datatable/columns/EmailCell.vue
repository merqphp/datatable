<template>
  <a :href="href" class="underline underline-offset-4">{{ label }}</a>
</template>

<script setup lang="ts">
defineProps<{
  label: string

  href: string
}>()
</script>
