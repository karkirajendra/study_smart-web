<script setup lang="ts">
defineProps<{ page: { title: string; body: string } }>()
</script>

<template>
  <div class="cms-body" style="max-width: 760px">
    <h1 class="text-h4 mb-4">{{ page.title }}</h1>
    <!-- The body is sanitised on the server before it is sent. -->
    <div v-html="page.body" />
  </div>
</template>
